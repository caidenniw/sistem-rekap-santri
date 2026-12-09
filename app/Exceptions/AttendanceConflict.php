<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AttendanceConflict extends ConflictHttpException
{
    public function __construct()
    {
        parent::__construct('Presensi telah diubah petugas lain. Muat ulang sebelum menyimpan.');
    }
}
