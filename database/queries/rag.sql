-- Tham số theo thứ tự: cụm từ khóa, tên model, mảng ID mẫu dạng chuỗi,
-- mảng loại nguồn cho phép, vector 1536 số hoặc [] khi chỉ dùng từ khóa.
WITH hop_le AS (
    SELECT d.id, d.vec,
           MATCH(d.van_ban_tim) AGAINST (? IN NATURAL LANGUAGE MODE) AS diem_tu
    FROM doan_tri_thuc AS d
    JOIN nguon_tri_thuc AS n ON n.id = d.nguon_id
    WHERE n.cong_khai = 1 AND n.dang_dung = 1 AND n.ngay_duyet <= UTC_TIMESTAMP(6)
      AND (n.het_hieu_luc IS NULL OR n.het_hieu_luc > UTC_TIMESTAMP(6))
      AND d.mo_hinh = ?
      AND (n.ma_san_pham IS NULL OR JSON_CONTAINS(
          CAST(? AS JSON), JSON_QUOTE(CAST(n.ma_san_pham AS CHAR))))
      AND JSON_CONTAINS(CAST(? AS JSON), JSON_QUOTE(n.loai))
), cau_hoi AS (
    SELECT j.pos, j.x
    FROM JSON_TABLE(CAST(? AS JSON), '$[*]' COLUMNS (
        pos FOR ORDINALITY, x DOUBLE PATH '$' ERROR ON ERROR
    )) AS j LIMIT 1536
), do_gan AS (
    SELECT h.id, SUM(q.x * v.y) /
           NULLIF(SQRT(SUM(q.x * q.x) * SUM(v.y * v.y)), 0) AS cosine
    FROM hop_le AS h
    JOIN JSON_TABLE(CAST(h.vec AS JSON), '$[*]' COLUMNS (
        pos FOR ORDINALITY, y DOUBLE PATH '$' ERROR ON ERROR
    )) AS v ON TRUE
    LEFT JOIN cau_hoi AS q ON q.pos = v.pos
    WHERE EXISTS (SELECT 1 FROM cau_hoi)
    GROUP BY h.id
    HAVING COUNT(q.x * v.y) = 1536
), ngu_nghia AS (
    SELECT id, cosine, ROW_NUMBER() OVER (ORDER BY cosine DESC, id) AS hang
    FROM do_gan WHERE cosine IS NOT NULL
    ORDER BY cosine DESC, id LIMIT 12
), tu_khoa AS (
    SELECT id, ROW_NUMBER() OVER (ORDER BY diem_tu DESC, id) AS hang
    FROM hop_le WHERE diem_tu > 0
    ORDER BY diem_tu DESC, id LIMIT 12
)
SELECT d.id, d.noi_dung, n.ma_nguon, n.phien_ban, n.ma_san_pham, n.loai,
       n.id AS nguon_id, n.tieu_de, n.duong_dan, n.du_lieu_co,
       v.cosine, v.hang AS hang_ngu_nghia, k.hang AS hang_tu_khoa,
       COALESCE(1.0 / (60 + v.hang), 0) + COALESCE(1.0 / (60 + k.hang), 0) AS diem
FROM hop_le AS h
JOIN doan_tri_thuc AS d ON d.id = h.id
JOIN nguon_tri_thuc AS n ON n.id = d.nguon_id
LEFT JOIN ngu_nghia AS v ON v.id = h.id
LEFT JOIN tu_khoa AS k ON k.id = h.id
WHERE v.id IS NOT NULL OR k.id IS NOT NULL
ORDER BY diem DESC, d.id LIMIT 8;
