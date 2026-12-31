import { test } from 'node:test'
import assert from 'node:assert/strict'
import { grade } from './cham-chat.mjs'

// Số giả để kiểm phép tính. Không dùng làm biên bản chấm.
const sample = () => Array.from({ length: 20 }, (_, index) => ({
  id: 'T' + index, nguon_can: index < 10 ? 1 : 0, nguon_khop: index < 10 ? 1 : 0,
  dung: true, so_y: 2, co_can_cu: 2, loi_chan: false,
}))

test('Một đoạn đúng chưa đủ căn cứ so sánh. Tính cả lượt bỏ trống và giữ đúng ngưỡng.', () => {
  const rows = sample()
  rows[0].nguon_can = 2
  Object.assign(rows[1], { nguon_khop: 0, dung: false, co_can_cu: 0 })
  const report = grade(rows)
  assert.deepEqual([report.hit4.ok, report.du_nguon.ok, report.hit4.n], [9, 8, 10])
  assert.deepEqual([report.dung.percent, report.can_cu.percent, report.noi_dung], [90, 95, 'dat'])
  rows[2].co_can_cu--
  assert.equal(grade(rows).noi_dung, 'khong_dat')
})

test('Không có điểm khi thiếu mẫu hoặc lỗi chặn bị che bởi tỷ lệ tổng', () => {
  const rows = sample()
  assert.equal(grade(rows.slice(0, 19)).noi_dung, 'thieu_du_lieu')
  const noClaims = rows.map(r => ({ ...r, so_y: 0, co_can_cu: 0 }))
  assert.equal(grade(noClaims).can_cu.percent, null)
  assert.equal(grade(noClaims).noi_dung, 'thieu_du_lieu')
  rows[0].loi_chan = true
  assert.equal(grade(rows).noi_dung, 'co_loi_chan')
  assert.equal(grade(rows).dung.ok, 19)
})

test('Từ chối mã trùng, điểm không hợp lệ và trường ngoài phiếu', () => {
  for (const change of [{ id: 'T2' }, { nguon_khop: 2 }, { nguon_can: 5, nguon_khop: 5 },
    { so_y: -1 }, { co_can_cu: 3 }, { dung: 1 }, { noi_dung: 'x' }]) {
    const rows = sample()
    Object.assign(rows[0], change)
    assert.throws(() => grade(rows))
  }
})
