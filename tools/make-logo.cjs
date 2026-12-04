/**
 * آماده‌سازی لوگوی DLC: برش، حذف زمینه‌ی سفید، ساختن نسخه‌های وب‌پی.
 * اجرا:  NODE_PATH=/tmp/rig/node_modules node tools/make-logo.cjs \
 *          "tools/assets/logo-source-mark.png"
 *
 * نکته: منبع اصلی لوگو («لوگوی کامل» با نام و شعار داخل تصویر) در ارتفاع سربرگ
 * ناخوانا می‌شود؛ به همین دلیل فقط نشان (mark) و آیکن‌ها از این ابزار ساخته می‌شوند
 * و نام/شعار با HTML کنار نشان می‌آید. تصویر پیش‌فرض اشتراک‌گذاری هم از
 * tools/make-og.sh ساخته می‌شود.
 */
const fs = require('fs');
const path = require('path');
const sharp = require('sharp');

const SRC_MARK = process.argv[2] || path.join(__dirname, 'assets', 'logo-source-mark.png');
const OUT = path.join(__dirname, '..', 'dlc-child', 'assets', 'img');

// سفید را شفاف می‌کند و لبه‌ها را نرم نگه می‌دارد (بدون هاله‌ی سفید).
async function cutWhite(input, { threshold = 246, trim = true } = {}) {
  // اول روی سفید می‌نشانیم (بعضی فایل‌ها زمینه‌ی شفاف دارند و RGB سیاه)، بعد سفید را برمی‌داریم.
  let img = sharp(input).flatten({ background: '#ffffff' }).toColorspace('srgb');
  const { data, info } = await img.raw().toBuffer({ resolveWithObject: true });
  const out = Buffer.alloc(info.width * info.height * 4);
  for (let i = 0, j = 0; i < data.length; i += 3, j += 4) {
    const r = data[i], g = data[i + 1], b = data[i + 2];
    const min = Math.min(r, g, b);
    // هر چه به سفید نزدیک‌تر، شفاف‌تر.
    const a = min >= threshold ? 0 : Math.max(0, Math.min(255, Math.round(((threshold - min) / 26) * 255)));
    out[j] = r; out[j + 1] = g; out[j + 2] = b; out[j + 3] = a;
  }
  let pipe = sharp(out, { raw: { width: info.width, height: info.height, channels: 4 } });
  if (trim) pipe = pipe.trim({ threshold: 1 });
  return pipe.png().toBuffer();
}

// ضریب نویز را کم می‌کند: پیکسل‌های کاملاً شفاف را RGB صفر می‌دهد تا فایل کوچک شود.
async function squashAlpha(buf) {
  const { data, info } = await sharp(buf).raw().toBuffer({ resolveWithObject: true });
  for (let j = 0; j < data.length; j += 4) {
    if (data[j + 3] < 8) { data[j] = 0; data[j + 1] = 0; data[j + 2] = 0; data[j + 3] = 0; }
  }
  return sharp(data, { raw: { width: info.width, height: info.height, channels: 4 } });
}

async function main() {
  fs.mkdirSync(OUT, { recursive: true });

  // ۱) نشان کامل (نشان + DLC + Dream Language Center + شعار)

  // نسخه‌ی کاملِ لوگو در سایت استفاده نمی‌شود: در ارتفاع کمِ سربرگ، نام و شعارِ
  // داخل تصویر ناخوانا می‌شود. منبعش در tools/assets برای مرجع مانده است.

  // ۲) فقط نشان (بدون نوشته) برای آیکن و پاورقی
  const mark = await cutWhite(SRC_MARK, { threshold: 244 });
  const markMeta = await sharp(mark).metadata();
  console.log('mark trimmed', markMeta.width + 'x' + markMeta.height);
  await (await squashAlpha(mark)).resize({ height: 96 }).png({ compressionLevel: 9 }).toFile(path.join(OUT, 'logo-mark.png'));
  await (await squashAlpha(mark)).resize({ height: 192 }).webp({ quality: 92, alphaQuality: 95, effort: 6 }).toFile(path.join(OUT, 'logo-mark@2x.webp'));

  // ۳) آیکن سایت (favicon) و آیکن اپل: مربع، با زمینه‌ی کرم روشن.
  const ICON_BG = '#FAF6EE';
  for (const [size, name] of [[512, 'icon-512.png'], [192, 'icon-192.png'], [180, 'apple-touch-icon.png'], [32, 'favicon-32.png']]) {
    const inner = Math.round(size * 0.78);
    const scaled = await sharp(mark).resize({ width: inner, height: inner, fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } }).png().toBuffer();
    await sharp({ create: { width: size, height: size, channels: 4, background: ICON_BG } })
      .composite([{ input: scaled, gravity: 'center' }])
      .png({ compressionLevel: 9 })
      .toFile(path.join(OUT, name));
  }

  // ۴) تصویر اشتراک‌گذاری پیش‌فرض: tools/make-og.sh از tools/og-template.html
  //    با Chromium رندر می‌شود؛ resvg جهت RTL را نادیده می‌گیرد و متن فارسی را
  //    از لبه می‌بُرد، پس این تصویر اینجا ساخته نمی‌شود.

  for (const f of fs.readdirSync(OUT).filter((n) => /^(logo|icon|apple|favicon|og-)/.test(n))) {
    console.log(f, Math.round(fs.statSync(path.join(OUT, f)).size / 1024) + 'KB');
  }
}

main().catch((e) => { console.error(e); process.exit(1); });
