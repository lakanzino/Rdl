/**
 * آماده‌سازی لوگوی DLC: برش، حذف زمینه‌ی سفید، ساختن نسخه‌های وب‌پی.
 * اجرا:  NODE_PATH=/tmp/rig/node_modules node tools/make-logo.cjs <منبع>
 */
const fs = require('fs');
const path = require('path');
const sharp = require('sharp');

const SRC_FULL = process.argv[2] || '/tmp/arena-coding-uploads/file_00000000af9c8210a9ab14997e4cf6da.png';
const SRC_MARK = '/tmp/arena-coding-uploads/Picsart_26-12-04_19-24-51-393.png';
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
  const full = await cutWhite(SRC_FULL, { threshold: 244 });
  const fullMeta = await sharp(full).metadata();
  console.log('full trimmed', fullMeta.width + 'x' + fullMeta.height);

  // نسخه‌ی کامل فقط به‌عنوان مرجع نگه داشته می‌شود؛ در سایت استفاده نمی‌شود
  // (در ارتفاع کمِ سربرگ، نام و شعار داخل تصویر ناخوانا می‌شود).
  void full;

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

  // ۴) تصویر اشتراک‌گذاری پیش‌فرض (۱۲۰۰×۶۳۰)
  const ogMark = await sharp(mark).resize({ height: 430 }).png().toBuffer();
  const headline = Buffer.from(
    `<svg width="1200" height="630" xmlns="http://www.w3.org/2000/svg">
      <rect width="1200" height="630" fill="#14243A"/>
      <rect x="0" y="0" width="1200" height="8" fill="#C8452F"/>
    </svg>`
  );
  await sharp(headline)
    .composite([
      { input: ogMark, left: 800, top: 100 },
      {
        input: Buffer.from(
          `<svg width="760" height="630" xmlns="http://www.w3.org/2000/svg">
            <text x="70" y="250" fill="#FAF6EE" font-family="Vazirmatn, Tahoma, sans-serif" font-size="58" font-weight="700" direction="rtl">آموزشگاه زبان انگلیسی</text>
            <text x="70" y="340" fill="#E4DCCB" font-family="Vazirmatn, Tahoma, sans-serif" font-size="42" direction="rtl">DLC — دورود، لرستان</text>
            <text x="70" y="470" fill="#C8452F" font-family="Courier Prime, monospace" font-size="34">Learn. Communicate. Grow.</text>
          </svg>`
        ),
        left: 0, top: 0,
      },
    ])
    .jpeg({ quality: 88, mozjpeg: true })
    .toFile(path.join(OUT, 'og-default.jpg'));

  for (const f of fs.readdirSync(OUT).filter((n) => /^(logo|icon|apple|favicon|og-)/.test(n))) {
    console.log(f, Math.round(fs.statSync(path.join(OUT, f)).size / 1024) + 'KB');
  }
}

main().catch((e) => { console.error(e); process.exit(1); });
