// Chạy bằng Node 24 khi thay đổi phòng xe bên CNM. Laravel dùng các tệp đã xuất.
import { mkdir, readFile, writeFile, access } from 'node:fs/promises'
import { resolve } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'

const api = fileURLToPath(new URL('../api/', import.meta.url))
const web = resolve(process.argv[2] ?? fileURLToPath(new URL('../../CNM/web/', import.meta.url)))
const fromWeb = path => import(pathToFileURL(resolve(web, path)).href)
const { featuredBikes } = await fromWeb('src/features/catalog/sample.ts')
const { makeBicycle } = await fromWeb('src/features/studio/bicycle.ts')
const { GLTFExporter } = await fromWeb('node_modules/three/examples/jsm/exporters/GLTFExporter.js')
const { GLTFLoader } = await fromWeb('node_modules/three/examples/jsm/loaders/GLTFLoader.js')

// Với GLB không dùng texture, Three.js chỉ cần đọc Blob thành ArrayBuffer.
globalThis.FileReader = class {
  async readAsArrayBuffer(blob) {
    this.result = await blob.arrayBuffer()
    this.onloadend()
  }
}

const folder = resolve(api, 'public/models/showroom')
await mkdir(folder, { recursive: true })
const catalog = {}
for (const bike of featuredBikes) {
  const { id, name, brand, category, image, material, description, variants } = bike
  if (!/^[a-z0-9-]+$/.test(id) || catalog[id] || !variants.length) throw Error('Mã xe không hợp lệ ' + id)
  const photo = '/images/' + image + '.jpg'
  await access(resolve(web, 'public' + photo))
  const model = makeBicycle(bike)
  model.scale.setScalar(0.001) // mm trong phòng xe, mét trong glTF
  for (const part of model.children) part.geometry.deleteAttribute('uv')
  const glb = await new GLTFExporter().parseAsync(model, { binary: true })
  const { scene } = await new GLTFLoader().parseAsync(glb, '')
  if (scene.getObjectByName(id)?.children.length !== model.children.length) throw Error('Thiếu chi tiết xe ' + id)
  const file = resolve(folder, id + '.glb')
  const bytes = Buffer.from(glb)
  const existing = await readFile(file).catch(error => {
    if (error.code !== 'ENOENT') throw error
  })
  if (!existing?.equals(bytes)) await writeFile(file, bytes)
  catalog[id] = {
    ten: name, hang: brand.toLowerCase(), ten_hang: brand, nhom: category.slug,
    gia: Math.min(...variants.map(v => v.price)), noi_bat: true, mo_ta: description,
    thong_so: { 'Chất liệu': material }, anh: photo,
    bien_the: variants.map(v => [v.sku, bike.color, v.size, bike.wheel.replace('″', ''), v.stock, v.price]),
  }
  console.log(id, bytes.length, 'bytes')
}
await writeFile(resolve(api, 'resources/showroom.json'), JSON.stringify(catalog, null, 2) + '\n')
