<?php

declare(strict_types=1);

namespace App\Services\Wims;

use CodeIgniter\Database\BaseConnection;
use DomainException;

final class HuLabelService
{
    private BaseConnection $db;
    private LabelGeneratorService $svg;
    private AuditService $audit;

    public function __construct(BaseConnection $db)
    {
        $this->db    = $db;
        $this->svg   = new LabelGeneratorService();
        $this->audit = new AuditService($db);
    }

    public function listTemplates(int $companyId): array
    {
        return $this->db->table('wims_label_templates')
            ->groupStart()
                ->where('company_id', $companyId)
                ->orWhere('company_id', 0)
            ->groupEnd()
            ->where('status', 'active')
            ->orderBy('company_id', 'DESC')
            ->orderBy('is_default', 'DESC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function generateLabelJob(
        int $huId,
        ?int $templateId,
        string $formatOverride,
        int $copies,
        TenantContext $ctx
    ): array {
        $hu = $this->db->table('wims_handling_units')
            ->where('company_id', $ctx->companyId)
            ->where('id', $huId)
            ->get()
            ->getRowArray();
        if (!$hu) {
            throw new DomainException('Handling unit not found.');
        }

        $template = null;
        if ($templateId !== null && $templateId > 0) {
            $template = $this->db->table('wims_label_templates')
                ->where('id', $templateId)
                ->groupStart()
                    ->where('company_id', $ctx->companyId)
                    ->orWhere('company_id', 0)
                ->groupEnd()
                ->get()
                ->getRowArray();
        }
        if (!$template) {
            $template = $this->db->table('wims_label_templates')
                ->groupStart()
                    ->where('company_id', $ctx->companyId)
                    ->orWhere('company_id', 0)
                ->groupEnd()
                ->where('status', 'active')
                ->orderBy('is_default', 'DESC')
                ->get()
                ->getRowArray();
        }
        if (!$template) {
            throw new DomainException('No active label template found.');
        }

        $format = trim($formatOverride) !== '' ? trim($formatOverride) : (string) $template['barcode_format'];
        $allowedFormats = ['code128', 'gs1_128', 'qr', 'code128_qr'];
        if (!in_array($format, $allowedFormats, true)) {
            throw new DomainException('Unsupported barcode format: ' . $format);
        }

        $huType = $this->db->table('wims_hu_types')->where('id', (int) $hu['hu_type_id'])->get()->getRowArray();
        $pos    = !empty($hu['current_position_id'])
            ? $this->db->table('wims_positions')->where('id', (int) $hu['current_position_id'])->get()->getRowArray()
            : null;

        $sscc        = (string) ($hu['sscc'] ?? '');
        $barcodeVal  = $format === 'gs1_128'
            ? ($sscc !== '' ? '(00)' . $sscc : '(91)' . $hu['hu_no'])
            : (string) $hu['barcode_value'];
        $qrPayload   = (string) $hu['qr_value'];
        $barcodeSvg  = $this->svg->renderCode128Svg($barcodeVal);
        $qrSvg       = $this->svg->renderQrSvg($qrPayload);

        $rendered = strtr((string) $template['template_body'], [
            '{{hu_no}}'         => htmlspecialchars((string) $hu['hu_no'], ENT_QUOTES, 'UTF-8'),
            '{{sscc}}'          => htmlspecialchars($sscc !== '' ? $sscc : 'INTERNAL', ENT_QUOTES, 'UTF-8'),
            '{{status}}'        => htmlspecialchars((string) $hu['status'], ENT_QUOTES, 'UTF-8'),
            '{{hu_type}}'       => htmlspecialchars((string) ($huType['name'] ?? 'HU'), ENT_QUOTES, 'UTF-8'),
            '{{location_code}}' => htmlspecialchars((string) ($pos['location_code'] ?? 'UNASSIGNED'), ENT_QUOTES, 'UTF-8'),
            '{{barcode_svg}}'   => $barcodeSvg,
            '{{qr_svg}}'        => $qrSvg,
        ]);

        if ($format === 'code128_qr' && !str_contains((string) $template['template_body'], '{{qr_svg}}')) {
            $rendered .= '<div class="mt-2">' . $qrSvg . '</div>';
        }

        $now    = gmdate('Y-m-d H:i:s');
        $copies = max(1, min(100, $copies));

        $this->db->table('wims_label_print_jobs')->insert([
            'company_id'       => $ctx->companyId,
            'warehouse_id'     => (int) $hu['warehouse_id'],
            'template_id'      => (int) $template['id'],
            'handling_unit_id' => $huId,
            'barcode_format'   => $format,
            'barcode_value'    => $barcodeVal,
            'copies'           => $copies,
            'rendered_svg'     => $rendered,
            'status'           => 'printed',
            'printed_by'       => $ctx->userId,
            'printed_at'       => $now,
            'created_at'       => $now,
        ]);
        $jobId = (int) $this->db->insertID();

        $this->db->table('wims_hu_movements')->insert([
            'company_id'       => $ctx->companyId,
            'warehouse_id'     => (int) $hu['warehouse_id'],
            'handling_unit_id' => $huId,
            'event_type'       => 'label_print',
            'from_position_id' => $hu['current_position_id'],
            'to_position_id'   => $hu['current_position_id'],
            'from_status'      => $hu['status'],
            'to_status'        => $hu['status'],
            'scan_code'        => $barcodeVal,
            'reference_type'   => 'label_print_job',
            'reference_id'     => $jobId,
            'notes'            => sprintf('Printed %d %s label(s)', $copies, $format),
            'performed_by'     => $ctx->userId,
            'created_at'       => $now,
        ]);

        $this->audit->record(
            $ctx->companyId,
            $ctx->userId,
            'label_print',
            'handling_unit',
            (string) $huId,
            null,
            ['job_id' => $jobId, 'format' => $format, 'copies' => $copies],
            $ctx->ipAddress,
            $ctx->requestId
        );

        return [
            'job_id'         => $jobId,
            'barcode_format' => $format,
            'barcode_value'  => $barcodeVal,
            'copies'         => $copies,
            'rendered_html'  => $rendered,
        ];
    }
}
