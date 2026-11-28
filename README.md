# TechNoVa — iPhone do'koni (papkasiz variant)

Barcha fayllar BITTA papkada turadi, masalan: C:\xampp\htdocs\backend\applestore\

## O'rnatish
1. Zip ichidagi hamma fayllarni shu papkaga ochib qo'ying (ichida yangi papka yaratmang).
2. XAMPP da Apache va MySQL ni yoqing.
3. phpMyAdmin -> `apple-store` bazasi -> Import -> database.sql
   (ESKI jadvallar o'chib, yangi iPhone ma'lumotlari bilan qayta yaratiladi.)
4. Oching: http://localhost/backend/applestore/index.php

Admin: login.php -> admin@technova.uz / Admin123!  (kirgach parolni almashtiring)

## VIDEOLAR — fayllarni shu papkaga tashlang (nomi aynan shunday bo'lsin)
| Fayl | Qayerda ko'rinadi |
|---|---|
| hero.mp4 | Sayt tepasidagi to'liq ekran video |
| iphone-x.mp4 | iPhone X · XS · XS Max bo'limi |
| iphone-11.mp4 | iPhone 11 seriyasi |
| iphone-12.mp4 | iPhone 12 seriyasi |
| iphone-13.mp4 ... iphone-18.mp4 | 13 dan 18 gacha bo'limlar |

- .webm ham bo'ladi (masalan iphone-x.webm).
- Video o'zi avtomatik o'ynaydi (ovozsiz, takrorlanadi, tugmalarsiz). Brauzer to'xtatib qo'ysa, saytning istalgan joyiga tekkanda (sichqoncha, bosish, surish, aylantirish) darhol ishga tushadi.
- Fayl yo'q bo'lsa, o'rnida "video joyi" belgisi ko'rinadi. Fayl qo'yilishi bilan o'zi almashadi.
- Maslahat: video hajmini 10–20 MB atrofida, H.264 (mp4) formatida saqlang.

## Yangi model / rasm qo'shish
Admin panel -> Mahsulotlar. Seriyani tanlang (iPhone 13, 14 ...), rasm va galereya yuklang.
Texnik xususiyatlar: `Nomi: qiymat | Nomi: qiymat` (birinchi 6 tasi kartochkada, qolgani «Barcha xususiyatlar» ichida).

## Muhim
- Narxlar — namunaviy (demo), admin paneldan o'zgartiring.
- Muddatli to'lov foizlari: app.js -> CREDIT_MARKUP
- iPhone XS, XS Max, 11 Pro Max, 12 Pro Max uchun rasm hali yo'q — "Rasm tez orada" belgisi chiqadi.
