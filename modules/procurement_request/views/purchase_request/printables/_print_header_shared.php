<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php

if (!function_exists('pr_printable_header_styles')) {
    function pr_printable_header_styles()
    {
        return <<<CSS
        .print-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 10px 18px;
            margin-bottom: 14px;
            background: #144f16;
            color: #fff;
            border-radius: 4px;
        }
        .print-bar a {
            color: #fff;
            text-decoration: underline;
        }
        .btn-print {
            border: 0;
            background: #d2b14d;
            color: #222;
            font-weight: 700;
            padding: 7px 16px;
            border-radius: 4px;
            cursor: pointer;
        }
        .heading-top {
            text-align: center;
            margin-bottom: 2px;
            font-size: 10pt;
            font-weight: 700;
            letter-spacing: .2px;
            text-transform: uppercase;
        }
        .heading-sub {
            text-align: center;
            font-size: 10pt;
            margin-bottom: 12px;
        }
        .form-title {
            text-align: center;
            font-size: 18pt;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 12px;
            letter-spacing: .8px;
        }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .meta-grid td {
            border: 0 !important;
            vertical-align: top;
            padding: 0;
        }
        .meta-left {
            width: 48%;
            padding-right: 14px !important;
        }
        .meta-right {
            width: 52%;
        }
        .meta-right-row {
            display: flex;
            align-items: baseline;
            gap: 8px;
            margin-bottom: 4px;
        }
        .meta-label {
            min-width: 112px;
            font-weight: 700;
        }
        .meta-value {
            flex: 1 1 auto;
            border-bottom: 1px solid #000;
            min-height: 18px;
            padding: 0 4px 1px;
        }
        .office-value {
            border-bottom: 1px solid #000;
            min-height: 18px;
            padding: 0 4px 2px;
            margin-bottom: 2px;
            font-weight: 700;
        }
        .office-caption {
            text-align: center;
            font-size: 8.4pt;
            margin-top: 2px;
        }
        .general-description {
            text-align: center;
            text-transform: uppercase;
            font-weight: 700;
            font-size: 12pt;
            margin: 8px 0 10px;
            letter-spacing: .4px;
        }
        .purpose-row {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 12px;
        }
        .purpose-label {
            width: 72px;
            font-weight: 700;
        }
        .purpose-value {
            flex: 1 1 auto;
            border-bottom: 1px solid #000;
            min-height: 22px;
            padding: 0 4px 3px;
        }
CSS;
    }
}

if (!function_exists('pr_printable_header_build')) {
    function pr_printable_header_build($title, $pr = null, $ppmp = null, array $options = [])
    {
        $office_name = trim((string) ($options['office_name'] ?? ($ppmp->department_name ?? $pr->department_name ?? '')));
        $general_description = trim((string) ($options['general_description'] ?? ($pr->project_title ?? $pr->general_description ?? $ppmp->general_description ?? $ppmp->project_title ?? '')));
        $purpose = trim((string) ($options['purpose'] ?? ($pr->purpose ?? $ppmp->project_purpose ?? '')));
        $fund_cluster = trim((string) ($options['fund_cluster'] ?? (($pr->fund_source_name ?? $ppmp->fund_source_name ?? '') . (!empty($pr->fund_source_code) ? ' (' . $pr->fund_source_code . ')' : ''))));
        $rcc = trim((string) ($options['rcc'] ?? ($ppmp->rcc ?? $pr->rcc ?? '')));
        $date_value = (string) ($options['date_value'] ?? (!empty($pr->pr_date) ? date('D, d F Y', strtotime($pr->pr_date)) : date('D, d F Y')));
        $number_value = (string) ($options['number_value'] ?? ($pr->pr_number ?? ''));
        $back_url = (string) ($options['back_url'] ?? (!empty($pr->id) ? admin_url('procurement_request/purchase_request/view/' . (int) $pr->id) : admin_url('procurement_request/purchase_request')));

        $meta_rows = $options['meta_rows'] ?? [
            ['label' => 'Fund Cluster', 'value' => $fund_cluster],
            ['label' => 'RCC', 'value' => $rcc],
        ];

        return [
            'heading_top' => (string) ($options['heading_top'] ?? 'Administrative Services Office'),
            'heading_sub' => (string) ($options['heading_sub'] ?? 'Procurement Division'),
            'title' => (string) $title,
            'bar_title' => (string) ($options['bar_title'] ?? $title),
            'office_name' => $office_name,
            'office_caption' => (string) ($options['office_caption'] ?? 'Office/Department/Division/Unit/Project'),
            'general_description' => $general_description,
            'purpose' => $purpose,
            'purpose_label' => (string) ($options['purpose_label'] ?? 'Purpose'),
            'number_label' => (string) ($options['number_label'] ?? 'Document Number'),
            'number_value' => $number_value,
            'date_label' => (string) ($options['date_label'] ?? 'Date'),
            'date_value' => $date_value,
            'meta_rows' => is_array($meta_rows) ? $meta_rows : [],
            'back_url' => $back_url,
            'print_access_only' => !empty($options['print_access_only']),
        ];
    }
}

if (!function_exists('pr_render_printable_header')) {
    function pr_render_printable_header(array $header)
    {
        $heading_top = strtoupper(trim((string) ($header['heading_top'] ?? 'Administrative Services Office')));
        $heading_sub = trim((string) ($header['heading_sub'] ?? 'Procurement Division'));
        $title = trim((string) ($header['title'] ?? 'Printable Document'));
        $bar_title = trim((string) ($header['bar_title'] ?? $title));
        $office_name = strtoupper(trim((string) ($header['office_name'] ?? '')));
        $office_caption = trim((string) ($header['office_caption'] ?? 'Office/Department/Division/Unit/Project'));
        $general_description = strtoupper(trim((string) ($header['general_description'] ?? '')));
        $purpose = trim((string) ($header['purpose'] ?? ''));
        $purpose_label = trim((string) ($header['purpose_label'] ?? 'Purpose'));
        $number_label = trim((string) ($header['number_label'] ?? 'Document Number'));
        $number_value = trim((string) ($header['number_value'] ?? ''));
        $date_label = trim((string) ($header['date_label'] ?? 'Date'));
        $date_value = trim((string) ($header['date_value'] ?? ''));
        $meta_rows = is_array($header['meta_rows'] ?? null) ? $header['meta_rows'] : [];
        $back_url = trim((string) ($header['back_url'] ?? admin_url('procurement_request/purchase_request')));

        ob_start();
        ?>
        <div class="print-bar no-print">
            <div><strong><?php echo htmlspecialchars($bar_title); ?></strong></div>
            <div style="display:flex; gap:8px; align-items:center;">
                <a href="<?php echo htmlspecialchars($back_url); ?>">Back</a>
                <button class="btn-print" onclick="window.print()">Print</button>
            </div>
        </div>

        <div class="heading-top"><?php echo htmlspecialchars($heading_top); ?></div>
        <div class="heading-sub"><?php echo htmlspecialchars($heading_sub); ?></div>
        <div class="form-title"><?php echo htmlspecialchars($title); ?></div>

        <table class="meta-grid">
            <tr>
                <td class="meta-left">
                    <div class="office-value"><?php echo htmlspecialchars($office_name ?: ' '); ?></div>
                    <div class="office-caption"><?php echo htmlspecialchars($office_caption); ?></div>
                </td>
                <td class="meta-right">
                    <div class="meta-right-row">
                        <div class="meta-label"><?php echo htmlspecialchars($number_label); ?> :</div>
                        <div class="meta-value"><?php echo htmlspecialchars($number_value ?: ' '); ?></div>
                        <div class="meta-label" style="min-width:54px;"><?php echo htmlspecialchars($date_label); ?> :</div>
                        <div class="meta-value"><?php echo htmlspecialchars($date_value ?: ' '); ?></div>
                    </div>
                    <?php foreach ($meta_rows as $meta_row): ?>
                        <div class="meta-right-row">
                            <div class="meta-label"><?php echo htmlspecialchars((string) ($meta_row['label'] ?? '')); ?> :</div>
                            <div class="meta-value"><?php echo htmlspecialchars((string) ($meta_row['value'] ?? ' ')); ?></div>
                        </div>
                    <?php endforeach; ?>
                </td>
            </tr>
        </table>

        <?php if ($general_description !== ''): ?>
            <div class="general-description"><?php echo htmlspecialchars($general_description); ?></div>
        <?php endif; ?>

        <?php if ($purpose !== ''): ?>
            <div class="purpose-row">
                <div class="purpose-label"><?php echo htmlspecialchars($purpose_label); ?> :</div>
                <div class="purpose-value"><?php echo htmlspecialchars($purpose); ?></div>
            </div>
        <?php endif; ?>
        <?php

        return ob_get_clean();
    }
}

if (!function_exists('pr_printable_autoprint_script')) {
    function pr_printable_autoprint_script()
    {
        $should_autoprint = isset($_GET['download']) && $_GET['download'] === 'pdf';
        if (!$should_autoprint) {
            return '';
        }

        return <<<HTML
        <script>
        (function () {
            var runPrint = function () {
                setTimeout(function () {
                    window.print();
                }, 350);
            };

            if (document.readyState === 'complete') {
                runPrint();
            } else {
                window.addEventListener('load', runPrint);
            }
        }());
        </script>
HTML;
    }
}
