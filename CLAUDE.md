# ff-php

## Ortak geliştirme kuralları (finansfatura/docs)

İki geliştiriciyiz; kuralların tam metni `finansfatura/docs` deposunda `CLAUDE.md`. Depolar yan yana klonluysa aşağıdaki satır onu yükler:

@../docs/CLAUDE.md

Özet (docs yerelde yoksa da geçerli):
1. **Yeni bir özelliğe başlamadan önce** `docs` deposunu çek ve `OZELLIKLER.md` + `ozellikler/*.md` + plan belgelerinde özelliği ara. Varsa yeniden yazma, onu genişlet; bulduğunu ya da bulamadığını kullanıcıya söyle. Büyük işte `OZELLIKLER.md` > "Geliştirmede" tablosuna satır ekleyip push et.
2. **Özellik prod'a çıkınca** (`v*` etiketi) `docs/ozellikler/` içindeki ilgili bölümü güncelle ve kullanıcıya görünen özellikler için `docs/duyurular/YYYY-MM-DD-<ad>.md` duyuru taslağı hazırla. Duyuru backoffice > Duyurular'dan, kullanıcı onayıyla yayınlanır; Claude kendisi yayınlamaz.
