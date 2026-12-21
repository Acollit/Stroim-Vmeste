#!/bin/sh
set -e

W="wp --path=/var/www/html --allow-root"

echo "Создаём категории каталога..."
$W wc product_cat create --name="Двери и фурнитура" --slug=doors-hardware --user=1 2>/dev/null || true
$W wc product_cat create --name="Плитка и керамогранит" --slug=tile-ceramic --user=1 2>/dev/null || true
$W wc product_cat create --name="Краски и сухие смеси" --slug=paint-mixes --user=1 2>/dev/null || true
$W wc product_cat create --name="Кирпич, силикат, керамзит" --slug=brick-silicate --user=1 2>/dev/null || true
$W wc product_cat create --name="Гидроизоляция и крепёж" --slug=waterproofing-fasteners --user=1 2>/dev/null || true
$W wc product_cat create --name="Потолки и напольные покрытия" --slug=ceilings-flooring --user=1 2>/dev/null || true

echo "Создаём атрибут «Бренд»..."
$W wc product_attribute create --name="Бренд" --slug=brand --type=select --user=1 2>/dev/null || true

cat_id() {
  $W wc product_cat list --slug="$1" --field=id --user=1
}

DOORS=$(cat_id doors-hardware)
TILE=$(cat_id tile-ceramic)
PAINT=$(cat_id paint-mixes)
BRICK=$(cat_id brick-silicate)
WATERPROOF=$(cat_id waterproofing-fasteners)
CEILINGS=$(cat_id ceilings-flooring)

# $1 name  $2 sku  $3 price  $4 sale ("" если нет)  $5 cat id  $6 brand  $7 collection  $8 featured 0/1  $9 unit
create_product() {
  if [ -n "$4" ]; then
    id=$($W wc product create \
      --name="$1" --sku="$2" --regular_price="$3" --sale_price="$4" \
      --categories="[{\"id\":$5}]" --status=publish --featured="$8" --user=1 --porcelain)
  else
    id=$($W wc product create \
      --name="$1" --sku="$2" --regular_price="$3" \
      --categories="[{\"id\":$5}]" --status=publish --featured="$8" --user=1 --porcelain)
  fi

  $W post meta update "$id" _collection "$7" --user=1 >/dev/null
  $W post meta update "$id" _unit_label "$9" --user=1 >/dev/null
  $W post term set "$id" pa_brand "$6" --user=1 >/dev/null
  echo "  + $1 (ID $id)"
}

echo "Создаём товары — Хиты продаж..."
create_product "Серая · Царговая 350×2000" 278431 8940 "" "$DOORS" MSTERA Тоскана 1 "за полотно"
create_product "Бежевый · Керамогранит 600×600" 390204 1290 "" "$TILE" Пиастрелла Пиастрелла 1 "за м²"
create_product "Штукатурка гипсовая Ротбанд 30 кг" 278440 624 "" "$PAINT" Knauf Knauf 1 "за мешок"
create_product "Матовый хром · Ручка на розетке" 415602 1480 "" "$DOORS" Punto Punto 1 "комплект на дверь"
create_product "Герметик санитарный белый 280 мл" 402118 389 "" "$WATERPROOF" Soudal Soudal 1 "за тубу"
create_product "Белый дуб · Со стеклом 800×2000" 278902 11300 "" "$DOORS" Остиум Верона 1 "за полотно"

echo "Создаём товары — Акции..."
create_product "Венге · Филёнчатая 600×2000" 277810 8900 7480 "$DOORS" "Владимирская ф-ка дверей" Классика 0 "за полотно"
create_product "Грунт-эмаль по ржавчине 3 в 1" 411528 899 759 "$PAINT" "Betta Color" "Betta Color" 0 "за баллон"
create_product "Серый · Керамогранит под бетон" 390518 1160 980 "$TILE" "Квадро декор" "Квадро декор" 0 "за м²"
create_product "Сетка-рабица 55×55, 1,5×10 м" 387021 1420 1199 "$WATERPROOF" Tech-krep Tech-krep 0 "за рулон"
create_product "Дуб натуральный · Ламинат 33 класс" 392044 1350 1140 "$CEILINGS" Belper Belper 0 "за м²"
create_product "Пена монтажная профи 750 мл" 402540 560 479 "$WATERPROOF" Soudal Soudal 0 "за баллон"

echo "Создаём товары — Новинки..."
create_product "Антрацит · Скрытого монтажа 700×2000" 279140 24800 "" "$DOORS" "Optima Porte" Invisible 0 "за полотно"
create_product "Шпатлёвка полимерная финишная КР 5 кг" 278317 539 "" "$PAINT" Старатели Старатели 0 "за мешок"
create_product "Саморез по дереву 4,2×75, 200 шт." 388904 740 "" "$WATERPROOF" Tech-krep Tech-krep 0 "за упаковку"
create_product "Кремовая · Раздвижная 800×2000" 279320 16400 "" "$DOORS" Дипос Лофт 0 "за полотно"
create_product "Терраццо · Керамогранит 600×1200" 391022 2180 "" "$TILE" Пиастрелла Пиастрелла 0 "за м²"
create_product "Пропитка для дерева Ultra 2,5 л" 403118 1890 "" "$PAINT" Pinotex Pinotex 0 "за литр"

echo "Готово."
