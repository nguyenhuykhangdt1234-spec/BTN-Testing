<?php

namespace App\Contracts;

use App\Models\Invoice;
use App\Models\Student;
use App\Models\Term;

interface InvoiceSynchronizer
{
    public function sync(Student $student, Term $term): Invoice;
}
