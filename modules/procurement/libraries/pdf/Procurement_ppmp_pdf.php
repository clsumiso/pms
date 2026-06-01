<?php

defined('BASEPATH') or exit('No direct script access allowed');

include_once(LIBSPATH . 'pdf/App_pdf.php');

class Procurement_ppmp_pdf extends App_pdf
{
    protected $ppmp_data;

    public function __construct($ppmp_data, $tag = '')
    {
        $this->ppmp_data = $ppmp_data;
        $this->tag = $tag;

        parent::__construct();

        $title = !empty($ppmp_data->ppmp->control_number)
            ? $ppmp_data->ppmp->control_number
            : 'PPMP-' . $ppmp_data->ppmp->id;

        $this->SetTitle($title);
        $this->setPageOrientation('L', true, 0);
        $this->SetMargins(8, 10, 8);
        $this->SetAutoPageBreak(true, 12);
    }

    public function prepare()
    {
        $this->set_view_vars([
            'ppmp' => $this->ppmp_data->ppmp,
            'items' => $this->ppmp_data->items,
            'signatories' => $this->ppmp_data->signatories,
            'fiscal_year' => $this->ppmp_data->fiscal_year,
            'mode_name' => $this->ppmp_data->mode_name,
            'grand_total' => $this->ppmp_data->grand_total,
        ]);

        return $this->build();
    }

    protected function type()
    {
        return 'procurement_ppmp';
    }

    protected function file_path()
    {
        return module_dir_path(PROCUREMENT_MODULE_NAME, 'views/pdf/procurement_ppmp_pdf.php');
    }
}
