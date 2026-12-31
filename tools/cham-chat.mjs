// B04 · Đọc phiếu chấm ẩn danh từ stdin. Không nhận văn bản câu hỏi hoặc câu trả lời.
import { readFileSync } from 'node:fs'
import { pathToFileURL } from 'node:url'

const fields = ['id', 'nguon_can', 'nguon_khop', 'dung', 'so_y', 'co_can_cu', 'loi_chan']
const count = n => Number.isSafeInteger(n) && n >= 0 && n <= 1000

export function grade(rows) {
  if (!Array.isArray(rows) || !rows.length) throw new Error('Thiếu phiếu')
  const seen = new Set()
  let hits = 0, complete = 0, targets = 0, correct = 0, claims = 0, supported = 0, blockers = 0
  for (const r of rows) {
    if (!r || typeof r !== 'object' || Object.keys(r).length !== fields.length || !fields.every(k => Object.hasOwn(r, k))
        || typeof r.id !== 'string' || !/^[A-Z][A-Z0-9_-]{0,39}$/.test(r.id) || seen.has(r.id)
        || ![r.nguon_can, r.nguon_khop, r.so_y, r.co_can_cu].every(count)
        || r.nguon_khop > Math.min(4, r.nguon_can) || r.co_can_cu > r.so_y
        || typeof r.dung !== 'boolean' || typeof r.loi_chan !== 'boolean') {
      throw new Error('Phiếu sai cấu trúc hoặc trùng mã')
    }
    seen.add(r.id)
    if (r.nguon_can > 0) {
      targets++
      if (r.nguon_khop > 0) hits++
      if (r.nguon_khop === r.nguon_can) complete++
    }
    if (r.loi_chan) blockers++
    if (r.dung && !r.loi_chan && r.nguon_khop === r.nguon_can) correct++
    claims += r.so_y
    supported += r.co_can_cu
  }
  const enough = rows.length >= 20 && targets >= 10 && claims > 0
  const meets = hits * 100 >= 90 * targets && correct * 100 >= 90 * rows.length && supported * 100 >= 95 * claims
  const ratio = (ok, n) => ({ ok, n, percent: n ? Math.round(10000 * ok / n) / 100 : null })
  return {
    hit4: ratio(hits, targets), du_nguon: ratio(complete, targets), dung: ratio(correct, rows.length),
    can_cu: ratio(supported, claims), loi_chan: blockers,
    noi_dung: blockers ? 'co_loi_chan' : !enough ? 'thieu_du_lieu' : meets ? 'dat' : 'khong_dat',
  }
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  try {
    const lines = readFileSync(0, 'utf8').replace(/^\uFEFF/, '').trim().split(/\r?\n/)
    const report = grade(lines.map(line => JSON.parse(line)))
    console.log(JSON.stringify(report, null, 2))
    if (report.noi_dung !== 'dat') process.exitCode = report.noi_dung === 'thieu_du_lieu' ? 2 : 1
  } catch {
    console.error('Không đọc được phiếu. Kiểm tra định dạng JSONL, trường và mã trùng theo CHAT_8D.md.')
    process.exitCode = 3
  }
}
