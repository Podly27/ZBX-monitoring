# Top items LLD

[English](#english) | [Česky](#česky)

## English

A Zabbix dashboard widget that displays one row per low-level discovery (LLD) entity, with configurable columns for discovered items and triggers. A host can be selected directly or passed from another widget, such as Honeycomb. Access follows the current user's Zabbix permissions.

### Requirements and installation

Designed for Zabbix frontend 7.0.x and 8.0.x. It has been deployed on 8.0.0; a separate 7.0 installation has not been integration-tested. API branches for both versions are covered by automated tests using mocks.

Copy `lld_table` into the frontend `modules/` directory, scan for modules under **Administration → General → Modules**, enable **Top items LLD**, and add it to a dashboard. The web server must be able to read the files.

### Configuration

Select a host or connect the **Host** field to a host-producing widget. Under **Selected template prototypes**, select a template and add item or trigger prototype columns. Columns can be edited, removed and reordered; up to six are supported. The prototypes must belong to the same LLD rule, and their identifying item keys must contain one common LLD macro. The selected host must inherit those prototypes from the template.

Alternative sources select item prototypes by discovery rule or use manual key patterns containing `{#ID}`. Numeric columns can show a value, bar, segmented indicators or sparkline, with configurable ranges, colors and thresholds. Trigger instances are green when OK and use severity colors for problems; unavailable or disabled triggers show a dash. Rows can be sorted and limited; history aggregation uses the configured period.

**Inactive discovered rows** controls whether rows are shown grayed out (default), hidden, or shown normally. A row is inactive when all of its matched items are disabled or marked lost by discovery; a row with at least one enabled, currently discovered item stays active. Hiding happens before sorting and the row limit. Displayed historical values may be stale.

For example, the [Ubiquiti airCube template](../../Templates/Home/Ubiquiti-airCube/README.md) can display discovered Wi-Fi clients and their signal status.

### Limitations and tests

This is not a complete Top hosts replacement: trends, dashboard time period, value mapping and sorting by clicking the header are not supported. Latest values may be stale. Sparkline scaling is per item. Prototype access depends on user permissions.

Run the tests from this directory with `TEST_ZABBIX_VERSION=7.0.0 php tests/controller_test.php`, repeat with `8.0.0`, and do the same for `tests/selection_test.php`. Also run `php tests/render_trigger_test.php` and `php tests/render_gauge_test.php`. Test in your own environment before relying on it.

## Česky

Dashboardový widget Zabbixu zobrazí pro každou entitu objevenou pomocí LLD jeden řádek a umožní nastavit sloupce pro její položky a triggery. Host může být vybrán přímo nebo předán z jiného widgetu, například Honeycombu. Přístup se řídí oprávněními přihlášeného uživatele.

### Požadavky a instalace

Widget je určen pro frontend Zabbix 7.0.x a 8.0.x. Byl nasazen na verzi 8.0.0; samostatná instalace 7.0 nebyla integračně otestována. Větve API pro obě verze pokrývají automatizované testy s imitací API.

Zkopírujte adresář `lld_table` do `modules/` frontendu, v **Administration → General → Modules** vyhledejte moduly, povolte **Top items LLD** a přidejte ho na dashboard. Webserver musí mít právo soubory číst.

### Nastavení

Vyberte hosta nebo propojte pole **Host** s widgetem, který hosta předává. U zdroje **Selected template prototypes** vyberte šablonu a přidejte sloupce s prototypy položek nebo triggerů. Sloupce lze upravit, odebrat a přetažením měnit jejich pořadí; podporováno je nejvýše šest sloupců. Prototypy musejí patřit ke stejnému LLD pravidlu a klíče jejich identifikačních položek musejí obsahovat jedno společné LLD makro. Vybraný host musí prototypy dědit ze šablony.

Další zdroje umožňují vybrat prototypy podle discovery pravidla nebo zadat vzory klíčů s `{#ID}`. Číselné sloupce zobrazují hodnotu, pruh, segmentované indikátory nebo minigraf s nastavitelným rozsahem, barvami a prahy. Trigger je ve stavu OK zelený, při problému má barvu své závažnosti; nedostupný nebo zakázaný trigger se zobrazuje pomlčkou. Řádky lze řadit a omezit jejich počet; agregace používá nastavené historické období.

**Inactive discovered rows** určuje, zda se neaktivní řádky zobrazí šedě (výchozí), skryjí, nebo zobrazí normálně. Řádek je neaktivní, pokud jsou všechny odpovídající položky zakázané nebo označené discovery jako ztracené; pokud je alespoň jedna povolená a aktuálně objevená, zůstává aktivní. Skrytí probíhá před řazením a omezením počtu řádků. Zobrazené historické hodnoty mohou být zastaralé.

Například se [šablonou Ubiquiti airCube](../../Templates/Home/Ubiquiti-airCube/README.md) lze zobrazit objevené Wi-Fi klienty a stav jejich signálu.

### Omezení a testy

Widget není úplnou náhradou Top hosts: nepodporuje trendy, časové období dashboardu, mapování hodnot ani řazení kliknutím na záhlaví. Poslední hodnoty mohou být zastaralé. Měřítko minigrafu se odvozuje pro každou položku zvlášť. Přístup k prototypům závisí na uživatelských oprávněních.

Testy spusťte z adresáře modulu pomocí `TEST_ZABBIX_VERSION=7.0.0 php tests/controller_test.php`, zopakujte s `8.0.0` a stejně spusťte `tests/selection_test.php`. Dále spusťte `php tests/render_trigger_test.php` a `php tests/render_gauge_test.php`. Před použitím widget vyzkoušejte ve vlastním prostředí.
