# And Order WP

**And Order WP** egy WooCommerce-re épülő WordPress plugin éttermi rendelések egyszerűsített kezeléséhez.

- Készítő: AndrasG + AI
- Verzió: 1.1.0
- URL: https://github.com/galandras12/and-Older-WP
- Licenc: GPL-2.0-or-later

## Élő bemutató

A plugin működés közben megtekinthető egy ingyenes teszt weboldalon:
**https://andorder.freedev.app/**

## Követelmények

| | |
|---|---|
| WordPress | 6.5 vagy újabb (a `Requires Plugins` fejléc miatt) |
| WooCommerce | 7.0 vagy újabb |
| PHP | 7.4 vagy újabb |

HPOS (nagy teljesítményű rendeléstárolás) és klasszikus rendeléstárolás mellett egyaránt működik.

## Fő funkciók

### Éttermi alapok
- Modern WordPress admin vezérlőpult éttermi áttekintéssel (mai rendelések, feldolgozás alatt, menüelemek, kategóriák).
- WooCommerce termékekre épülő étel- és itallista, képes termékkategóriák menü kategóriaként.
- Aktiváláskor létrejövő éttermi attribútumok **és alapértelmezett értékeik**: méret, köret, szósz, feltét, allergén jelölés.
- Éttermi termékadatok minden ételhez: elkészítési idő, csípősség, allergének, kiemelt ajánlat.
  Ezek megjelennek a **termékoldalon**, a **terméklistákban** (ajánlat jelölés), a **kosárban** (allergének) és a **rendelési tételeken** is.
- Konyhai rendelésösszegzés a rendelés szerkesztő képernyőn: állapot, fizetési mód, megjegyzés, becsült elkészítési idő és tételenkénti allergének.

### Lebegő kosár
Teljesen testreszabható, a beállítások **Lebegő kosár** fülén:

| Beállítás | Választható értékek |
|---|---|
| Be-/kikapcsolás | igen / nem |
| Gomb formája | kerek / négyzetes |
| Ikon | bevásárló kocsi / szatyor / troli |
| Gomb színe | tetszőleges hex szín |
| Ikon színe | tetszőleges hex szín |
| Elhelyezkedés | bal felső / jobb felső / bal alsó / jobb alsó sarok |
| Tartalom elrendezése | tételes lista (szöveg + ár) / négyzetes rács (termékfotóval) |
| Tételszám buborék | igen / nem |

Viselkedés:
- A panel animációval csúszik be: **jobb** oldali pozíciónál jobbról, **bal** oldalinál balról.
- Nyitott állapotban a háttér elhomályosodik (`backdrop-filter`).
- Bezárás a sarokban lévő **X**-szel, a **Vásárlás folytatása** gombbal, a háttérre kattintva vagy **Esc**-kel.
- Reszponzív: telefonon a képernyő **90%-át**, asztali gépen legfeljebb **40%-át** tölti ki.
- Tartalma: kosártételek (mennyiség módosítással és eltávolítással), részösszeg, kedvezmény, **adó (ÁFA)** és **végösszeg**.
- Minden művelet a WooCommerce `wc-ajax` végpontjain fut, és a natív `woocommerce_add_to_cart_fragments` fragmenteket adja vissza, így a téma fejlécében lévő mini kosár is frissül.

### AJAX „Kosárba teszem" javítás
Az áruházi főoldalon és a kategórialistákon gyakran nem működik az AJAX-os kosárba tétel. A plugin három ponton avatkozik be (mind ki-/bekapcsolható az **Általános** fülön):

1. Sorba állítja a `wc-add-to-cart` és `wc-cart-fragments` szkripteket akkor is, ha a WooCommerce beállítás vagy egy optimalizáló bővítmény kihagyná őket.
2. Pótolja a hiányzó `add_to_cart_button ajax_add_to_cart` osztályokat és a `data-product_id` attribútumot a sablon által felülírt gombokon.
3. Ha a natív szkript egyáltalán nem érhető el, saját `wc-ajax` végponttal és kliensoldali kezelővel veszi át a gombok kezelését.

## Fájlszerkezet

```
and-order-wp.php                        Plugin fejléc, konstansok, HPOS deklaráció
uninstall.php                           Eltávolításkori takarítás
includes/
  class-and-order-wp.php                Betöltő és közös segédfüggvények
  class-and-order-wp-settings.php       Beállítások tárolása és tisztítása
  class-and-order-wp-install.php        Aktiválás, alapértelmezett attribútumok
  class-and-order-wp-admin.php          Menü, vezérlőpult, füles beállítási felület
  class-and-order-wp-product-data.php   Éttermi termékadatok (admin + frontend)
  class-and-order-wp-orders.php         Konyhai rendelésösszegző (HPOS-kompatibilis)
  class-and-order-wp-ajax-cart.php      AJAX kosárba tétel helyreállítása
  class-and-order-wp-floating-cart.php  Lebegő kosár
assets/css/admin.css                    Admin stílusok
assets/css/floating-cart.css            Lebegő kosár stílusok
assets/js/admin.js                      Admin viselkedés, élő előnézet
assets/js/floating-cart.js              Lebegő kosár viselkedés
languages/and-order-wp.pot              Fordítási sablon
```

## Telepítés

1. Másold a plugint a WordPress `wp-content/plugins/and-order-wp` könyvtárába.
2. Aktiváld a WooCommerce bővítményt.
3. Aktiváld az **And Order WP** plugint.
4. Nyisd meg az adminban az **And Order WP → Beállítások** menüpontot.

A **Rendszerállapot** fülön ellenőrizheted a WooCommerce verziót, a HPOS állapotát, a kompatibilitási deklarációt, az AJAX kosárba tétel beállítását és az éttermi attribútumokat.

## Fejlesztőknek

Szűrők:

| Szűrő | Leírás |
|---|---|
| `and_order_wp_floating_cart_active` | `false`-ra állítva elrejti a lebegő kosarat az adott kérésben. |

Esemény:

| Esemény | Leírás |
|---|---|
| `and_order_wp_cart_updated` | A `document.body`-n sül el minden sikeres fragmentcsere után. |

## Eltávolítás

Az `uninstall.php` törli a plugin beállításait és az éttermi termék metaadatokat.
A globális attribútumokat (méret, köret, szósz, feltét, allergén) **szándékosan meghagyja**, mert a meglévő termékvariációk hivatkoznak rájuk.

## Changelog

### 1.1.0
- **Javítva:** a HPOS kompatibilitási deklaráció soha nem futott le (a `before_woocommerce_init` a `plugins_loaded` -1 prioritásán tüzel).
- **Javítva:** a konyhai meta box nem jelent meg HPOS mellett (hibás képernyő-azonosító és `WP_Post` feltételezés).
- **Javítva:** a „Variációk" almenü fejléckiküldés után próbált átirányítani; mostantól sima link.
- **Javítva:** a „Választható variációk" kártya és a „Rendelések" link rossz URL-re mutatott (utóbbi HPOS nélkül hibát adott).
- **Javítva:** az éttermi termékadatok sehol nem jelentek meg - most a termékoldalon, a listákban, a kosárban és a rendelési tételeken is láthatók.
- **Javítva:** az admin stíluslap nem töltődött be a rendelés- és termékképernyőn.
- **Javítva:** az `and-order-card-ready` osztályhoz nem tartozott animáció.
- **Javítva:** a mai rendelések számlálása az összes rendelés ID-ját betöltötte, és a szerver időzónáját használta a WordPress időzónája helyett.
- **Javítva:** hiányzó nonce- és jogosultság-ellenőrzés a termékmezők mentésénél.
- **Javítva:** teljes i18n (`load_plugin_textdomain` + `languages/and-order-wp.pot`), minden felületi szöveg fordítható.
- **Javítva:** ellentmondó verziókövetelmény (`Requires Plugins` mellé `Requires at least: 6.5`).
- **Új:** füles beállítási felület (Általános / Lebegő kosár / Rendszerállapot) élő előnézettel.
- **Új:** lebegő kosár teljes testreszabással.
- **Új:** AJAX „Kosárba teszem" helyreállítása az áruházi listákon.
- **Új:** aktiváláskor az attribútumok alapértelmezett értékei is létrejönnek.
- **Új:** `uninstall.php`, `LICENSE`, `readme.txt`.

### 1.0.0
- Első kiadás.
