<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Create web_InputSiswa on MySQL only (mirrors legacy InputSiswa + NO_WA).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP PROCEDURE IF EXISTS web_InputSiswa');

        DB::unprepared(<<<'SQL'
CREATE PROCEDURE web_InputSiswa(
    p_NIMRAW varchar(9),
    p_NMCUSTRAW VARCHAR(70),
    p_DESC02 VARCHAR(50),
    p_CODE02 VARCHAR(50),
    p_CODE01 VARCHAR(5),
    p_DESC03 VARCHAR(50),
    p_DESC04 VARCHAR(50),
    p_DESC05 VARCHAR(250),
    p_CODE04 VARCHAR(5),
    p_GENUS VARCHAR(50),
    p_CODE05 VARCHAR(5),
    p_NO_WA VARCHAR(32)
)
BEGIN
    DECLARE isExist INT;
    DECLARE isClassExist INT;
    DECLARE IDClass INT;
    DECLARE isExistAcaYear INT;
    DECLARE p_NIM varchar(9);
    DECLARE p_NMCUST varchar(70);
    DECLARE p_DESC01 VARCHAR(50);

    SELECT id, count(id) INTO IDClass, isClassExist FROM mst_kelas
    WHERE kelas = p_DESC03
      AND jenjang = p_DESC02
      AND unit = p_CODE02
      AND CODE01 = p_CODE01;

    SELECT DESC01 INTO p_DESC01 FROM mst_sekolah WHERE CODE01 = p_CODE01;

    SELECT IFNULL(COUNT(urut), 0) INTO isExistAcaYear FROM mst_thn_aka WHERE thn_aka = p_DESC04;

    SELECT REPLACE(p_NIMRAW, "'", "") INTO p_NIM;
    SELECT REPLACE(p_NIM, "`", "") INTO p_NIM;
    SELECT REPLACE(p_NIM, " ", "") INTO p_NIM;
    SELECT REPLACE(p_NIM, ".", "") INTO p_NIM;
    SELECT TRIM(LEADING '0' FROM p_NIM) INTO p_NIM;
    SELECT REPLACE(p_NMCUSTRAW, "'", "") INTO p_NMCUST;
    SELECT REPLACE(p_NMCUST, "`", "") INTO p_NMCUST;

    SELECT IFNULL(COUNT(CUSTID), 0) INTO isExist FROM SCCTCUST WHERE NOCUST = p_NIM AND CODE01 = p_CODE01;

    IF isExist = 0 AND isClassExist = 1 AND isExistAcaYear = 1 AND p_NIMRAW <> '' THEN
        INSERT INTO SCCTCUST (
            NOCUST, NUM2ND, NMCUST, DESC02, CODE02, CODE01,
            DESC03, DESC04, DESC05, CODE04, CODE03, GENUS, CODE05,
            LastUpdate, DESC01, NO_WA
        ) VALUES (
            p_NIM, '-', p_NMCUST, p_DESC02, p_CODE02, p_CODE01,
            p_DESC03, p_DESC04, p_DESC05, p_CODE04, IDClass, p_GENUS, p_CODE05,
            NOW(), p_DESC01, p_NO_WA
        );

        INSERT INTO sm_user (userlogin, kunci, ket, CODE01)
        VALUES (p_NIM, '40bd001563085fc35165329ea1ff5c5ecbdbbeef', 'Input', p_CODE01);
    ELSEIF isExist = 1 THEN
        SELECT IFNULL(COUNT(CUSTID), 0) INTO isExist FROM SCCTCUST
        WHERE NOCUST = p_NIM AND DESC04 = p_DESC04;

        IF isExist = 1 AND isClassExist = 1 THEN
            UPDATE SCCTCUST SET
                DESC01 = p_DESC01,
                DESC02 = p_DESC02,
                DESC03 = p_DESC03,
                DESC05 = p_DESC05,
                CODE04 = p_CODE04,
                CODE02 = p_CODE02,
                CODE03 = IDClass,
                GENUS = p_GENUS,
                CODE05 = p_CODE05,
                NO_WA = p_NO_WA,
                LastUpdate = NOW()
            WHERE NOCUST = p_NIM AND DESC04 = p_DESC04 AND CODE01 = p_CODE01;
        END IF;
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP PROCEDURE IF EXISTS web_InputSiswa');
    }
};
