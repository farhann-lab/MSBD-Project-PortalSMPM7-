CREATE PROCEDURE `sp_kenaikan_kelas_pratinjau`(
    IN p_tasm_asal VARCHAR(5),IN p_ta_tujuan SMALLINT UNSIGNED,IN p_peta JSON)
SQL SECURITY DEFINER READS SQL DATA
BEGIN
    DECLARE v_total INT DEFAULT 0;
    DECLARE v_distinct INT DEFAULT 0;
    IF p_tasm_asal IS NULL OR p_tasm_asal NOT REGEXP '^[0-9]{4}2$' OR
       p_ta_tujuan IS NULL OR p_ta_tujuan<>fn_ta_dari_tasm(p_tasm_asal)+1 OR
       p_peta IS NULL OR JSON_TYPE(p_peta)<>'ARRAY' OR JSON_LENGTH(p_peta)=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Periode/JSON peta kenaikan tidak valid';
    END IF;
    SELECT COUNT(*),COUNT(DISTINCT mp.kelas_asal) INTO v_total,v_distinct
      FROM JSON_TABLE(p_peta,'$[*]' COLUMNS(
           kelas_asal INT PATH '$.kelas_asal' ERROR ON EMPTY ERROR ON ERROR,
           kelas_tujuan INT PATH '$.kelas_tujuan' ERROR ON EMPTY ERROR ON ERROR
           )) AS mp;
    IF v_total<>v_distinct THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Ada kelas asal berulang dalam JSON peta'; END IF;
    IF EXISTS (
        SELECT 1
        FROM JSON_TABLE(p_peta,'$[*]' COLUMNS(
            kelas_asal INT PATH '$.kelas_asal' ERROR ON EMPTY ERROR ON ERROR,
            kelas_tujuan INT PATH '$.kelas_tujuan' ERROR ON EMPTY ERROR ON ERROR
        )) AS mp
        LEFT JOIN m_kelas ka ON ka.id=mp.kelas_asal
        LEFT JOIN m_kelas kt ON kt.id=mp.kelas_tujuan
        WHERE ka.tingkat IS NULL OR ka.tingkat NOT IN (7,8)
           OR (kt.id IS NOT NULL AND (kt.tingkat IS NULL OR kt.tingkat<>ka.tingkat+1))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Rombel asal harus tingkat 7 atau 8 dan tujuan harus setingkat lebih tinggi';
    END IF;
    SELECT nk.id_siswa,s.nama,ks.id_kelas AS kelas_asal,
           mp.kelas_tujuan AS kelas_tujuan,
           CASE
             WHEN mp.kelas_tujuan IS NULL THEN 'BELUM_DIPETAKAN'
             WHEN k_tujuan.id IS NULL THEN 'KELAS_TUJUAN_TIDAK_ADA'
             WHEN EXISTS(SELECT 1 FROM t_kelas_siswa x WHERE x.id_siswa=nk.id_siswa AND x.ta=p_ta_tujuan)
                  THEN 'SUDAH_DITEMPATKAN'
             ELSE 'SIAP'
           END AS status_pratinjau
    FROM t_naikkelas nk
    JOIN m_siswa s ON s.id=nk.id_siswa
    JOIN t_kelas_siswa ks ON ks.id_siswa=nk.id_siswa
         AND ks.ta=fn_ta_dari_tasm(p_tasm_asal)
         AND ks.id=(SELECT MAX(y.id) FROM t_kelas_siswa y
                    WHERE y.id_siswa=nk.id_siswa AND y.ta=fn_ta_dari_tasm(p_tasm_asal))
    JOIN m_kelas ka ON ka.id=ks.id_kelas AND ka.tingkat IN (7,8)
    LEFT JOIN JSON_TABLE(p_peta,'$[*]' COLUMNS(
        kelas_asal INT PATH '$.kelas_asal' ERROR ON EMPTY ERROR ON ERROR,
        kelas_tujuan INT PATH '$.kelas_tujuan' ERROR ON EMPTY ERROR ON ERROR
        )) AS mp ON mp.kelas_asal=ks.id_kelas
    LEFT JOIN m_kelas k_tujuan ON k_tujuan.id=mp.kelas_tujuan
    WHERE nk.ta=p_tasm_asal AND nk.naik='Y' AND s.stat_data<>'M'
      AND nk.id=(SELECT MAX(n2.id) FROM t_naikkelas n2
                 WHERE n2.id_siswa=nk.id_siswa AND n2.ta=nk.ta)
    ORDER BY ks.id_kelas,s.nama,nk.id_siswa;
END
