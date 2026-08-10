=== And Order WP ===
Contributors: andrasg
Tags: woocommerce, restaurant, food ordering, floating cart, ajax add to cart
Requires at least: 6.5
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce alapú éttermi rendeléskezelő menükhöz, kategóriákhoz, variációkhoz, éttermi termékadatokhoz és testreszabható lebegő kosárhoz.

== Description ==

Az And Order WP kizárólag WooCommerce-re épül, és éttermi webshopok napi munkáját egyszerűsíti.

* Modern admin vezérlőpult éttermi áttekintéssel.
* Képes WooCommerce termékkategóriák menü kategóriaként.
* Éttermi attribútumok alapértelmezett értékekkel: méret, köret, szósz, feltét, allergén jelölés.
* Éttermi termékadatok: elkészítési idő, csípősség, allergének, kiemelt ajánlat - a termékoldalon, a listákban, a kosárban és a rendelési tételeken is megjelenítve.
* Konyhai rendelésösszegzés a rendelés szerkesztő képernyőn, HPOS és klasszikus tárolás mellett egyaránt.
* Testreszabható lebegő kosár: forma, ikon, gomb- és ikonszín, sarok, tartalom elrendezése.
* Az áruházi listákon működő AJAX „Kosárba teszem" helyreállítása.

= Élő bemutató =

A plugin működés közben megtekinthető egy ingyenes teszt weboldalon: https://andorder.freedev.app/

== Installation ==

1. Töltsd fel a plugint a `/wp-content/plugins/and-order-wp` könyvtárba.
2. Aktiváld a WooCommerce bővítményt.
3. Aktiváld az And Order WP plugint a Bővítmények menüben.
4. Nyisd meg az And Order WP → Beállítások menüpontot.

== Frequently Asked Questions ==

= Működik HPOS mellett? =

Igen. A plugin deklarálja a `custom_order_tables` kompatibilitást, és a konyhai összegző mindkét tárolási módban megjelenik.

= Miért nem működik az AJAX kosárba tétel az áruház főoldalán? =

A leggyakoribb ok, hogy a sablon vagy egy optimalizáló bővítmény nem tölti be a `wc-add-to-cart` szkriptet, illetve a sablon felülírja a gombot és lemarad az `ajax_add_to_cart` osztály. A plugin Általános fülén lévő két kapcsoló mindkettőt orvosolja, és szükség esetén saját végponttal veszi át a gombok kezelését.

= Elrejthető a lebegő kosár bizonyos oldalakon? =

Igen, az `and_order_wp_floating_cart_active` szűrővel.

== Changelog ==

= 1.1.0 =
* Javítva: a HPOS kompatibilitási deklaráció soha nem futott le.
* Javítva: a konyhai meta box nem jelent meg HPOS mellett.
* Javítva: törött „Variációk" almenü és hibás admin URL-ek.
* Javítva: az éttermi termékadatok sehol nem jelentek meg a frontenden.
* Javítva: az admin stíluslap nem töltődött be a rendelés- és termékképernyőn.
* Javítva: rendelésszámlálás teljesítménye és időzónája.
* Javítva: nonce- és jogosultság-ellenőrzés a termékmezők mentésénél.
* Javítva: teljes i18n támogatás.
* Új: füles beállítási felület élő előnézettel.
* Új: testreszabható lebegő kosár.
* Új: AJAX „Kosárba teszem" helyreállítása.

= 1.0.0 =
* Első kiadás.

== Upgrade Notice ==

= 1.1.0 =
Fontos hibajavítások (HPOS, admin linkek, frontend megjelenítés) és új lebegő kosár funkció.
