<?php

namespace Tests\Unit\Helpers\Koperasi\Constants;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use Tests\TestCase;

class KoperasiConstantsTest extends TestCase
{
    /**
     * Test status constants are defined
     */
    public function test_status_constants_are_defined(): void
    {
        $this->assertEquals('pending', KoperasiConstants::STATUS_PENDING);
        $this->assertEquals('approve', KoperasiConstants::STATUS_APPROVED);
        $this->assertEquals('rejected', KoperasiConstants::STATUS_REJECTED);
    }

    /**
     * Test jenis pengajuan constants are defined
     */
    public function test_jenis_pengajuan_constants_are_defined(): void
    {
        $this->assertEquals('baru', KoperasiConstants::JENIS_PENGAJUAN_BARU);
        $this->assertEquals('top_up', KoperasiConstants::JENIS_PENGAJUAN_TOP_UP);
    }

    /**
     * Test value constants are defined
     */
    public function test_value_constants_are_defined(): void
    {
        $this->assertEquals('1', KoperasiConstants::VALUE_ACTIVE);
        $this->assertEquals('0', KoperasiConstants::VALUE_INACTIVE);
        $this->assertEquals('1', KoperasiConstants::VALUE_PAID);
        $this->assertEquals('0', KoperasiConstants::VALUE_UNPAID);
    }

    /**
     * Test role constants are defined
     */
    public function test_role_constants_are_defined(): void
    {
        $this->assertEquals('anggot', KoperasiConstants::ROLE_ANGGOTA);
        $this->assertEquals('kadmin', KoperasiConstants::ROLE_KETUA_ADMIN);
        $this->assertEquals('akredt', KoperasiConstants::ROLE_ADMIN_KREDIT);
        $this->assertEquals('ketuum', KoperasiConstants::ROLE_KETUA_UMUM);
        $this->assertEquals('atrans', KoperasiConstants::ROLE_ADMIN_TRANSFER);
    }

    /**
     * Test transaction type constants are defined
     */
    public function test_transaction_type_constants_are_defined(): void
    {
        $this->assertEquals('debit', KoperasiConstants::TRANSACTION_TYPE_DEBIT);
        $this->assertEquals('kredit', KoperasiConstants::TRANSACTION_TYPE_KREDIT);
    }
}
