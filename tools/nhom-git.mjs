import { execFileSync } from 'node:child_process'
import { fileURLToPath } from 'node:url'

const prefix = 'featurebe/'
const repo = fileURLToPath(new URL('../', import.meta.url))
const members = ['minhhuy', 'nguyenhuynh', 'duchuy', 'conghuy', 'ngocchau', 'duyquoc', 'thokhang']

function git(...args) {
  return execFileSync('git', args, {cwd: repo, encoding: 'utf8', stdio: ['inherit', 'pipe', 'inherit']}).trim()
}

function branchName(member, feature) {
  if (!members.includes(member)) throw Error('Dùng tên đã phân công trong nhóm gồm ' + members.join(', '))
  if (!feature || !/^[a-z0-9]+$/.test(feature)) throw Error('Viết liền tên chức năng bằng chữ thường không dấu hoặc số, ví dụ dangnhap.')
  return prefix + member + '-' + feature
}

function subject(branch, text) {
  if (!text?.trim() || /[\r\n]/.test(text)) throw Error('Ghi nội dung đã làm trên một dòng.')
  return branch + ': ' + text.trim()
}

function currentBranch() {
  const current = git('branch', '--show-current')
  const parts = current.slice(prefix.length).split('-')
  if (!current.startsWith(prefix) || parts.length !== 2) {
    throw Error('Cần nhánh dạng ' + prefix + 'thokhang-dangnhap.')
  }
  return branchName(...parts)
}

function run(command, args) {
  if (command === 'mau' && args.length === 3) {
    const branch = branchName(args[0], args[1])
    console.log(branch)
    console.log(subject(branch, args[2]))
    return
  }
  if (command === 'nhanh' && args.length === 2) {
    const branch = branchName(...args)
    if (git('branch', '--show-current') !== 'main') throw Error('Kiểm tra công việc đang làm và chuyển về main trước khi tạo nhánh mới.')
    git('switch', '-c', branch)
    console.log(branch)
    return
  }
  if (command === 'ghi' && args.length === 1) {
    const title = subject(currentBranch(), args[0])
    if (!git('diff', '--cached', '--name-only')) throw Error('Chưa có tệp được chọn để commit.')
    console.log(git('commit', '-m', title))
    return
  }
  if (command === 'binh-luan' && args.length === 0) {
    const branch = currentBranch()
    const title = git('log', '-1', '--format=%s')
    if (!title.startsWith(branch + ': ')) throw Error('Commit gần nhất chưa khớp nhánh hiện tại.')
    console.log(title)
    return
  }
  throw Error('Dùng mau thokhang dangnhap "Nội dung đã làm", nhanh thokhang dangnhap, ghi "Nội dung đã làm" hoặc binh-luan.')
}

try {
  run(process.argv[2], process.argv.slice(3))
} catch (error) {
  console.error(error.message)
  process.exitCode = 1
}
