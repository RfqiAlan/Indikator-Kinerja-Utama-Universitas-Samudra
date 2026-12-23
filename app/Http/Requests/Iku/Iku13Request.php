<?php

namespace App\Http\Requests\Iku;

class Iku13Request extends IkuRequest
{
    protected string $tipeFile = 'pdf,jpg,jpeg,png,doc,docx,xls,xlsx,rar,zip';

    protected bool $tingkatUniversitas = true;

    protected function aturanIku(): array
    {
        return [];
    }
}
