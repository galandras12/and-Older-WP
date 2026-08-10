=== And Order WP ===
Contributors: andrasg
Tags: woocommerce, restaurant, food ordering, floating cart, ajax add to cart
Requires at least: 6.5
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.2.0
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
* Az áruházi listákon működő AJAX „Kosárba teszem" helyreállítása - a klasszikus sablonoknál és a blokk alapú „Termék gomb" blokknál egyaránt.

= Nyelvek =

A bővítmény kész fordítást tartalmaz angol, német, francia, román, szlovák és lengyel nyelvre. A nyelvi változatok (en_GB, de_AT, de_CH, fr_BE, fr_CA stb.) automatikusan az alapnyelvi fordítást kapják.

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

Két külön okról lehet szó. Klasszikus sablonoknál jellemzően a `wc-add-to-cart` szkript nem töltődik be, vagy a sablon felülírja a gombot és lemarad az `ajax_add_to_cart` osztály. Blokk témáknál a „Termék gomb" blokk az Interactivity API-ra és a Store API-ra épül; ha ezek a script modulok nem futnak le, a gomb kattintásra semmit nem csinál. A plugin Általános fülén lévő kapcsolók mindkét esetet orvosolják, és szükség esetén saját végponttal veszik át a gombok kezelését.

= Az üres kosár „Browse store" gombja rossz oldalra visz. Miért? =

A WooCommerce a Kosár oldal tartalmába (blokk témáknál a cart.html sablonba) beégeti a boltoldal akkori URL-jét, és később nem frissíti. Ha megváltoztatod a boltoldal állandó hivatkozását, a gomb a régi útvonalon marad. A plugin ezt futásidőben javítja; a végleges megoldás a gomb linkjének átállítása a szerkesztőben.

= A blokk gomb elveszíti a saját animációját? =

Igen, a „Blokk termékgombok klasszikus AJAX módban" kapcsoló bekapcsolva lecseréli a blokk „### a kosárban" animációját a klasszikus AJAX viselkedésre. A gomb felirata, az `aria-label` és a téma összes stílusosztálya változatlan marad. Ha az oldaladon a blokk natívan is jól működik, ezt a kapcsolót nyugodtan kikapcsolhatod.

= Elrejthető a lebegő kosár bizonyos oldalakon? =

Igen, az `and_order_wp_floating_cart_active` szűrővel.

== Changelog ==

= 1.2.0 =
* Új: teljes fordítás angol, német, francia, román, szlovák és lengyel nyelvre (mind a 165 szöveg).
* Új: nyelvi változatok visszavezetése az alapnyelvre (de_AT, en_GB, fr_CA stb.).
* Új: az aktiváláskor létrejövő attribútumok és értékeik a webhely nyelvén jönnek létre.
* Javítva: a WooCommerce hiányát jelző üzenet fordíthatatlan darabokból állt.

= 1.1.3 =
* Javítva: az 1.1.1 után a blokk termékgombokról eltűnt a „Kosárba teszem" felirat, mert a szerveroldali jelölésben a felirat spanje üres, és azt az Interactivity API töltötte fel. A plugin mostantól a data-wp-context JSON-ból menti ki és írja be a feliratot.

= 1.1.2 =
* Javítva: az „Üres kosár" blokk „Browse store" gombja a gyári /shop útvonalra mutatott a boltoldal tényleges állandó hivatkozása helyett. Új kapcsoló: Üres kosár „Browse store" linkjének javítása.

= 1.1.1 =
* Javítva: a WooCommerce „Termék gomb" blokk gombja nem tette kosárba a terméket, mert az Interactivity API kezelője nem futott le, a klasszikus szkript pedig szándékosan kihagyja a wc-interactive gombokat. Új kapcsoló: Blokk termékgombok klasszikus AJAX módban.
* Javítva: a lebegő kosár tartalék kezelője már nem ütközhet az Interactivity API-val.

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

= 1.2.0 =
Teljes angol, német, francia, román, szlovák és lengyel fordítás.

= 1.1.3 =
Visszahozza a blokk termékgombok „Kosárba teszem" feliratát, ami az 1.1.1-ben eltűnt.

= 1.1.2 =
Javítja az üres kosár „Browse store" gombját, ami a gyári /shop útvonalra mutatott.

= 1.1.1 =
Javítja a blokk alapú „Kosárba teszem" gombot, ami blokk témákon nem tette kosárba a terméket.

= 1.1.0 =
Fontos hibajavítások (HPOS, admin linkek, frontend megjelenítés) és új lebegő kosár funkció.
