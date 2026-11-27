<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Generator;

/**
 * Vocabulary for the synthetic catalogue. Product types include German compounds
 * ("Laufschuhe", "Kaffeemaschine") on purpose: decompounding is one of the things
 * the search index has to handle.
 */
final class CatalogVocabulary
{
    /**
     * Colour keys. Labels per locale come from lang/{locale}/attributes.php.
     */
    private const array COLORS = [
        'black', 'white', 'grey', 'silver', 'blue', 'navy', 'red', 'green', 'olive', 'beige', 'brown', 'pink', 'yellow', 'orange',
    ];

    /**
     * Material keys. Labels per locale come from lang/{locale}/attributes.php.
     */
    private const array MATERIALS = [
        'plastic', 'aluminium', 'stainless-steel', 'steel', 'cast-iron', 'glass', 'cotton', 'organic-cotton', 'polyester', 'wool', 'denim', 'leather', 'mesh', 'oak', 'fabric', 'velvet', 'nylon', 'rubber',
    ];

    /**
     * Model line names, combined with a suffix and sometimes a number.
     */
    private const array SERIES = [
        'Aero', 'Pulse', 'Terra', 'Nova', 'Vista', 'Orbit', 'Flux', 'Echo', 'Summit', 'Drift',
        'Halo', 'Core', 'Arc', 'Strata', 'Breeze', 'Fjord', 'Ember', 'Quartz', 'Atlas', 'Zephyr',
        'Ridge', 'Tundra', 'Vector', 'Lumen', 'Pace', 'Basalt', 'Comet', 'Delta', 'Mosaic', 'Ion',
    ];

    /**
     * Empty strings are repeated on purpose: most models have no suffix.
     */
    private const array SERIES_SUFFIXES = ['', '', '', ' Pro', ' Lite', ' Plus', ' Max', ' Air', ' X', ' S', ' 2', ' 3'];

    /**
     * Made-up brands and the departments they sell in.
     */
    private const array BRANDS = [
        'Nordvik' => ['electronics', 'home'],
        'Voltix' => ['electronics'],
        'Kestrel Audio' => ['electronics'],
        'Lumora' => ['electronics', 'furniture'],
        'Brennhaus' => ['home'],
        'Ferrum & Sohn' => ['home', 'garden'],
        'Altura' => ['sports', 'shoes'],
        'Polar Peak' => ['sports', 'fashion'],
        'Wavecrest' => ['electronics'],
        'Sorensen' => ['furniture'],
        'Kraków Works' => ['garden', 'home'],
        'Baltica' => ['fashion'],
        'Mistral' => ['fashion', 'shoes'],
        'Grauwerk' => ['garden'],
        'Odra' => ['home'],
        'Helix Labs' => ['electronics'],
        'Fennwood' => ['furniture'],
        'Trailhound' => ['sports', 'shoes'],
        'Kinetica' => ['sports', 'electronics'],
        'Saltmarsh' => ['fashion'],
        'Vela' => ['fashion', 'shoes'],
        'Oberland' => ['sports'],
        'Ironbark' => ['garden', 'furniture'],
        'Pixelmoor' => ['electronics'],
        'Hearth & Co' => ['home'],
        'Stilla' => ['furniture', 'home'],
        'Tatra Gear' => ['sports'],
        'Novacasa' => ['furniture'],
        'Quellwasser' => ['home'],
        'Runa' => ['fashion'],
        'Zenko' => ['electronics', 'home'],
        'Cobalt Street' => ['fashion', 'shoes'],
        'Lindqvist' => ['furniture'],
        'Waldmeister' => ['garden'],
        'Strider' => ['shoes'],
        'Ostsee' => ['fashion'],
        'Granite Lane' => ['furniture'],
        'Mako' => ['sports', 'electronics'],
        'Bauhof' => ['garden'],
        'Elvana' => ['home'],
        'Pinecrest' => ['sports'],
        'Solenne' => ['fashion'],
        'Tekno Polska' => ['electronics'],
        'Kaltwind' => ['sports', 'fashion'],
        'Morrow' => ['electronics', 'furniture'],
        'Rotkehl' => ['shoes'],
        'Vistula' => ['home', 'furniture'],
        'Quillon' => ['electronics'],
        'Harbor & Pine' => ['fashion'],
        'Torfhaus' => ['garden'],
        'Arktis' => ['sports'],
        'Wilda' => ['shoes', 'fashion'],
        'Ondine' => ['home'],
        'Brightline' => ['electronics'],
        'Eisberg' => ['home'],
        'Fjellstad' => ['sports', 'shoes'],
        'Mazur' => ['furniture'],
        'Cedar & Slate' => ['furniture', 'home'],
        'Ampero' => ['electronics'],
        'Gartenfreund' => ['garden'],
    ];

    /**
     * Departments, their categories and the product types sold in each, named the way shops in
     * each market name them.
     */
    private const array DEPARTMENTS = [
        'electronics' => [
            'name' => ['en' => 'Electronics', 'de' => 'Elektronik', 'pl' => 'Elektronika'],
            'features' => [
                ['en' => 'up to 30 hours of battery life', 'de' => 'bis zu 30 Stunden Akkulaufzeit', 'pl' => 'do 30 godzin pracy na baterii'],
                ['en' => 'fast USB-C charging', 'de' => 'schnelles Laden über USB-C', 'pl' => 'szybkie ładowanie przez USB-C'],
                ['en' => 'Bluetooth 5.3', 'de' => 'Bluetooth 5.3', 'pl' => 'Bluetooth 5.3'],
                ['en' => 'a two-year warranty', 'de' => 'zwei Jahre Garantie', 'pl' => 'dwa lata gwarancji'],
                ['en' => 'a companion app for iOS and Android', 'de' => 'eine Begleit-App für iOS und Android', 'pl' => 'aplikacja na iOS i Androida'],
                ['en' => 'low power consumption', 'de' => 'geringer Stromverbrauch', 'pl' => 'niskie zużycie energii'],
            ],
            'categories' => [
                'headphones' => [
                    'name' => ['en' => 'Headphones', 'de' => 'Kopfhörer', 'pl' => 'Słuchawki'],
                    'price' => [19, 449],
                    'colors' => ['black', 'white', 'silver', 'navy', 'pink'],
                    'materials' => ['plastic', 'aluminium'],
                    'types' => [
                        ['en' => 'Wireless Headphones', 'de' => 'Kabellose Kopfhörer', 'pl' => 'Słuchawki bezprzewodowe'],
                        ['en' => 'Noise Cancelling Headphones', 'de' => 'Kopfhörer mit Geräuschunterdrückung', 'pl' => 'Słuchawki z redukcją szumów'],
                        ['en' => 'In-Ear Earbuds', 'de' => 'In-Ear-Kopfhörer', 'pl' => 'Słuchawki douszne'],
                        ['en' => 'Sports Earbuds', 'de' => 'Sportkopfhörer', 'pl' => 'Słuchawki sportowe'],
                        ['en' => 'Gaming Headset', 'de' => 'Gaming-Headset', 'pl' => 'Zestaw słuchawkowy dla graczy'],
                    ],
                ],
                'smartphones' => [
                    'name' => ['en' => 'Smartphones', 'de' => 'Smartphones', 'pl' => 'Smartfony'],
                    'price' => [129, 1399],
                    'colors' => ['black', 'white', 'silver', 'blue', 'green'],
                    'materials' => ['aluminium', 'glass'],
                    'types' => [
                        ['en' => 'Smartphone 128 GB', 'de' => 'Smartphone 128 GB', 'pl' => 'Smartfon 128 GB'],
                        ['en' => 'Smartphone 256 GB', 'de' => 'Smartphone 256 GB', 'pl' => 'Smartfon 256 GB'],
                        ['en' => 'Rugged Smartphone', 'de' => 'Outdoor-Smartphone', 'pl' => 'Smartfon wzmocniony'],
                    ],
                ],
                'laptops' => [
                    'name' => ['en' => 'Laptops', 'de' => 'Laptops', 'pl' => 'Laptopy'],
                    'price' => [349, 2899],
                    'colors' => ['silver', 'grey', 'black'],
                    'materials' => ['aluminium', 'plastic'],
                    'types' => [
                        ['en' => 'Laptop 14"', 'de' => 'Notebook 14 Zoll', 'pl' => 'Laptop 14"'],
                        ['en' => 'Laptop 16"', 'de' => 'Notebook 16 Zoll', 'pl' => 'Laptop 16"'],
                        ['en' => 'Gaming Laptop', 'de' => 'Gaming-Laptop', 'pl' => 'Laptop gamingowy'],
                        ['en' => '2-in-1 Convertible Laptop', 'de' => '2-in-1-Convertible', 'pl' => 'Laptop 2w1'],
                    ],
                ],
                'tvs' => [
                    'name' => ['en' => 'TVs', 'de' => 'Fernseher', 'pl' => 'Telewizory'],
                    'price' => [199, 3499],
                    'colors' => ['black', 'silver'],
                    'materials' => ['plastic', 'aluminium'],
                    'types' => [
                        ['en' => '55" 4K LED TV', 'de' => '55 Zoll 4K-LED-Fernseher', 'pl' => 'Telewizor LED 4K 55"'],
                        ['en' => '65" OLED TV', 'de' => '65 Zoll OLED-Fernseher', 'pl' => 'Telewizor OLED 65"'],
                        ['en' => '43" Smart TV', 'de' => '43 Zoll Smart-TV', 'pl' => 'Smart TV 43"'],
                    ],
                ],
                'smartwatches' => [
                    'name' => ['en' => 'Smartwatches', 'de' => 'Smartwatches', 'pl' => 'Smartwatche'],
                    'price' => [39, 799],
                    'colors' => ['black', 'silver', 'pink', 'green', 'navy'],
                    'materials' => ['aluminium', 'stainless-steel', 'plastic'],
                    'types' => [
                        ['en' => 'Smartwatch', 'de' => 'Smartwatch', 'pl' => 'Smartwatch'],
                        ['en' => 'GPS Running Watch', 'de' => 'GPS-Laufuhr', 'pl' => 'Zegarek biegowy z GPS'],
                        ['en' => 'Fitness Tracker', 'de' => 'Fitnesstracker', 'pl' => 'Opaska sportowa'],
                    ],
                ],
                'speakers' => [
                    'name' => ['en' => 'Speakers', 'de' => 'Lautsprecher', 'pl' => 'Głośniki'],
                    'price' => [25, 899],
                    'colors' => ['black', 'grey', 'blue', 'red', 'beige'],
                    'materials' => ['plastic', 'fabric', 'aluminium'],
                    'types' => [
                        ['en' => 'Portable Bluetooth Speaker', 'de' => 'Tragbarer Bluetooth-Lautsprecher', 'pl' => 'Przenośny głośnik Bluetooth'],
                        ['en' => 'Soundbar', 'de' => 'Soundbar', 'pl' => 'Soundbar'],
                        ['en' => 'Smart Speaker', 'de' => 'Smart Speaker', 'pl' => 'Inteligentny głośnik'],
                    ],
                ],
            ],
        ],

        'home' => [
            'name' => ['en' => 'Home & Kitchen', 'de' => 'Haushalt & Küche', 'pl' => 'Dom i kuchnia'],
            'features' => [
                ['en' => 'dishwasher-safe parts', 'de' => 'spülmaschinenfeste Teile', 'pl' => 'części, które można myć w zmywarce'],
                ['en' => 'an energy-saving mode', 'de' => 'ein Energiesparmodus', 'pl' => 'tryb oszczędzania energii'],
                ['en' => 'a compact footprint', 'de' => 'eine kompakte Bauweise', 'pl' => 'kompaktowe wymiary'],
                ['en' => 'easy cleaning', 'de' => 'einfache Reinigung', 'pl' => 'łatwe czyszczenie'],
                ['en' => 'a five-year warranty', 'de' => 'fünf Jahre Garantie', 'pl' => 'pięć lat gwarancji'],
            ],
            'categories' => [
                'coffee-machines' => [
                    'name' => ['en' => 'Coffee Machines', 'de' => 'Kaffeemaschinen', 'pl' => 'Ekspresy do kawy'],
                    'price' => [39, 1299],
                    'colors' => ['black', 'silver', 'white', 'red'],
                    'materials' => ['stainless-steel', 'plastic'],
                    'types' => [
                        ['en' => 'Espresso Machine', 'de' => 'Espressomaschine', 'pl' => 'Ekspres ciśnieniowy'],
                        ['en' => 'Bean-to-Cup Coffee Machine', 'de' => 'Kaffeevollautomat', 'pl' => 'Ekspres automatyczny'],
                        ['en' => 'Filter Coffee Maker', 'de' => 'Filterkaffeemaschine', 'pl' => 'Ekspres przelewowy'],
                        ['en' => 'Milk Frother', 'de' => 'Milchaufschäumer', 'pl' => 'Spieniacz do mleka'],
                    ],
                ],
                'cookware' => [
                    'name' => ['en' => 'Cookware', 'de' => 'Kochgeschirr', 'pl' => 'Naczynia kuchenne'],
                    'price' => [12, 349],
                    'colors' => ['black', 'silver', 'grey', 'red'],
                    'materials' => ['stainless-steel', 'cast-iron', 'aluminium'],
                    'types' => [
                        ['en' => 'Frying Pan 28 cm', 'de' => 'Bratpfanne 28 cm', 'pl' => 'Patelnia 28 cm'],
                        ['en' => 'Saucepan', 'de' => 'Kochtopf', 'pl' => 'Garnek'],
                        ['en' => 'Cookware Set, 8 pieces', 'de' => 'Topfset, 8-teilig', 'pl' => 'Zestaw garnków, 8 elementów'],
                        ['en' => 'Dutch Oven', 'de' => 'Schmortopf', 'pl' => 'Garnek żeliwny'],
                    ],
                ],
                'vacuum-cleaners' => [
                    'name' => ['en' => 'Vacuum Cleaners', 'de' => 'Staubsauger', 'pl' => 'Odkurzacze'],
                    'price' => [59, 1099],
                    'colors' => ['black', 'white', 'grey', 'blue'],
                    'materials' => ['plastic'],
                    'types' => [
                        ['en' => 'Robot Vacuum', 'de' => 'Saugroboter', 'pl' => 'Robot sprzątający'],
                        ['en' => 'Cordless Vacuum Cleaner', 'de' => 'Akku-Staubsauger', 'pl' => 'Odkurzacz bezprzewodowy'],
                        ['en' => 'Bagless Vacuum Cleaner', 'de' => 'Beutelloser Staubsauger', 'pl' => 'Odkurzacz bezworkowy'],
                    ],
                ],
                'kettles' => [
                    'name' => ['en' => 'Kettles', 'de' => 'Wasserkocher', 'pl' => 'Czajniki'],
                    'price' => [15, 179],
                    'colors' => ['black', 'white', 'silver', 'beige', 'green'],
                    'materials' => ['stainless-steel', 'glass', 'plastic'],
                    'types' => [
                        ['en' => 'Electric Kettle 1.7 l', 'de' => 'Wasserkocher 1,7 l', 'pl' => 'Czajnik elektryczny 1,7 l'],
                        ['en' => 'Gooseneck Kettle', 'de' => 'Schwanenhals-Wasserkocher', 'pl' => 'Czajnik z wąską wylewką'],
                    ],
                ],
                'refrigerators' => [
                    'name' => ['en' => 'Refrigerators', 'de' => 'Kühlschränke', 'pl' => 'Lodówki'],
                    'price' => [249, 2499],
                    'colors' => ['white', 'silver', 'black'],
                    'materials' => ['stainless-steel', 'steel'],
                    'types' => [
                        ['en' => 'Fridge Freezer', 'de' => 'Kühl-Gefrierkombination', 'pl' => 'Lodówko-zamrażarka'],
                        ['en' => 'Under-Counter Fridge', 'de' => 'Unterbaukühlschrank', 'pl' => 'Lodówka podblatowa'],
                        ['en' => 'American Fridge Freezer', 'de' => 'Side-by-Side-Kühlschrank', 'pl' => 'Lodówka side by side'],
                    ],
                ],
            ],
        ],

        'fashion' => [
            'name' => ['en' => 'Fashion', 'de' => 'Mode', 'pl' => 'Moda'],
            'features' => [
                ['en' => 'a relaxed fit', 'de' => 'eine bequeme Passform', 'pl' => 'luźny krój'],
                ['en' => 'machine washable at 40 °C', 'de' => 'waschbar bei 40 °C', 'pl' => 'pranie w pralce w 40 °C'],
                ['en' => 'recycled packaging', 'de' => 'recycelte Verpackung', 'pl' => 'opakowanie z recyklingu'],
                ['en' => 'reinforced seams', 'de' => 'verstärkte Nähte', 'pl' => 'wzmocnione szwy'],
                ['en' => 'sizes XS to XXL', 'de' => 'Größen XS bis XXL', 'pl' => 'rozmiary od XS do XXL'],
            ],
            'categories' => [
                'jackets' => [
                    'name' => ['en' => 'Jackets', 'de' => 'Jacken', 'pl' => 'Kurtki'],
                    'price' => [39, 499],
                    'colors' => ['black', 'navy', 'olive', 'red', 'beige', 'grey'],
                    'materials' => ['polyester', 'nylon', 'wool', 'leather'],
                    'types' => [
                        ['en' => 'Winter Jacket', 'de' => 'Winterjacke', 'pl' => 'Kurtka zimowa'],
                        ['en' => 'Rain Jacket', 'de' => 'Regenjacke', 'pl' => 'Kurtka przeciwdeszczowa'],
                        ['en' => 'Down Jacket', 'de' => 'Daunenjacke', 'pl' => 'Kurtka puchowa'],
                        ['en' => 'Softshell Jacket', 'de' => 'Softshelljacke', 'pl' => 'Kurtka softshell'],
                    ],
                ],
                'hoodies' => [
                    'name' => ['en' => 'Hoodies & Sweatshirts', 'de' => 'Hoodies & Sweatshirts', 'pl' => 'Bluzy'],
                    'price' => [19, 129],
                    'colors' => ['black', 'grey', 'navy', 'green', 'pink', 'beige'],
                    'materials' => ['cotton', 'organic-cotton', 'polyester'],
                    'types' => [
                        ['en' => 'Hoodie', 'de' => 'Kapuzenpullover', 'pl' => 'Bluza z kapturem'],
                        ['en' => 'Zip Hoodie', 'de' => 'Kapuzenjacke', 'pl' => 'Bluza rozpinana z kapturem'],
                        ['en' => 'Crewneck Sweatshirt', 'de' => 'Sweatshirt mit Rundhalsausschnitt', 'pl' => 'Bluza klasyczna'],
                    ],
                ],
                'jeans' => [
                    'name' => ['en' => 'Jeans', 'de' => 'Jeans', 'pl' => 'Jeansy'],
                    'price' => [29, 179],
                    'colors' => ['blue', 'navy', 'black', 'grey'],
                    'materials' => ['denim', 'organic-cotton'],
                    'types' => [
                        ['en' => 'Slim Fit Jeans', 'de' => 'Slim-Fit-Jeans', 'pl' => 'Jeansy slim fit'],
                        ['en' => 'Straight Leg Jeans', 'de' => 'Straight-Fit-Jeans', 'pl' => 'Jeansy proste'],
                        ['en' => 'Wide Leg Jeans', 'de' => 'Weite Jeans', 'pl' => 'Jeansy szerokie'],
                    ],
                ],
                't-shirts' => [
                    'name' => ['en' => 'T-Shirts', 'de' => 'T-Shirts', 'pl' => 'Koszulki'],
                    'price' => [9, 59],
                    'colors' => ['white', 'black', 'grey', 'navy', 'red', 'green', 'yellow'],
                    'materials' => ['cotton', 'organic-cotton', 'wool'],
                    'types' => [
                        ['en' => 'Cotton T-Shirt', 'de' => 'Baumwoll-T-Shirt', 'pl' => 'Koszulka bawełniana'],
                        ['en' => 'Long Sleeve Top', 'de' => 'Langarmshirt', 'pl' => 'Koszulka z długim rękawem'],
                        ['en' => 'Polo Shirt', 'de' => 'Poloshirt', 'pl' => 'Koszulka polo'],
                    ],
                ],
            ],
        ],

        'shoes' => [
            'name' => ['en' => 'Shoes', 'de' => 'Schuhe', 'pl' => 'Obuwie'],
            'features' => [
                ['en' => 'a cushioned midsole', 'de' => 'eine gedämpfte Zwischensohle', 'pl' => 'amortyzowana podeszwa środkowa'],
                ['en' => 'a grippy rubber outsole', 'de' => 'eine griffige Gummisohle', 'pl' => 'przyczepna gumowa podeszwa'],
                ['en' => 'a waterproof membrane', 'de' => 'eine wasserdichte Membran', 'pl' => 'wodoodporna membrana'],
                ['en' => 'a removable insole', 'de' => 'eine herausnehmbare Einlegesohle', 'pl' => 'wyjmowana wkładka'],
                ['en' => 'EU sizes 36 to 47', 'de' => 'EU-Größen 36 bis 47', 'pl' => 'rozmiary EU od 36 do 47'],
            ],
            'categories' => [
                'running-shoes' => [
                    'name' => ['en' => 'Running Shoes', 'de' => 'Laufschuhe', 'pl' => 'Buty do biegania'],
                    'price' => [49, 249],
                    'colors' => ['black', 'white', 'blue', 'red', 'orange', 'pink'],
                    'materials' => ['mesh', 'polyester'],
                    'types' => [
                        ['en' => 'Road Running Shoes', 'de' => 'Straßenlaufschuhe', 'pl' => 'Buty do biegania po asfalcie'],
                        ['en' => 'Trail Running Shoes', 'de' => 'Traillaufschuhe', 'pl' => 'Buty do biegania w terenie'],
                        ['en' => 'Racing Shoes', 'de' => 'Wettkampfschuhe', 'pl' => 'Buty startowe'],
                    ],
                ],
                'sneakers' => [
                    'name' => ['en' => 'Sneakers', 'de' => 'Sneaker', 'pl' => 'Sneakersy'],
                    'price' => [39, 199],
                    'colors' => ['white', 'black', 'grey', 'beige', 'navy'],
                    'materials' => ['leather', 'fabric', 'mesh'],
                    'types' => [
                        ['en' => 'Low-Top Sneakers', 'de' => 'Low-Top-Sneaker', 'pl' => 'Sneakersy niskie'],
                        ['en' => 'High-Top Sneakers', 'de' => 'High-Top-Sneaker', 'pl' => 'Sneakersy za kostkę'],
                        ['en' => 'Canvas Shoes', 'de' => 'Leinenschuhe', 'pl' => 'Trampki'],
                    ],
                ],
                'hiking-boots' => [
                    'name' => ['en' => 'Hiking Boots', 'de' => 'Wanderschuhe', 'pl' => 'Buty trekkingowe'],
                    'price' => [69, 329],
                    'colors' => ['brown', 'black', 'grey', 'olive'],
                    'materials' => ['leather', 'nylon'],
                    'types' => [
                        ['en' => 'Hiking Boots', 'de' => 'Wanderstiefel', 'pl' => 'Buty trekkingowe za kostkę'],
                        ['en' => 'Approach Shoes', 'de' => 'Zustiegsschuhe', 'pl' => 'Buty podejściowe'],
                        ['en' => 'Winter Boots', 'de' => 'Winterstiefel', 'pl' => 'Buty zimowe'],
                    ],
                ],
            ],
        ],

        'sports' => [
            'name' => ['en' => 'Sports & Outdoors', 'de' => 'Sport & Outdoor', 'pl' => 'Sport i turystyka'],
            'features' => [
                ['en' => 'a lightweight build', 'de' => 'ein geringes Gewicht', 'pl' => 'niska waga'],
                ['en' => 'weather-resistant materials', 'de' => 'wetterfeste Materialien', 'pl' => 'materiały odporne na warunki atmosferyczne'],
                ['en' => 'a lifetime warranty on the frame', 'de' => 'lebenslange Garantie auf den Rahmen', 'pl' => 'dożywotnia gwarancja na ramę'],
                ['en' => 'reflective details', 'de' => 'reflektierende Details', 'pl' => 'elementy odblaskowe'],
                ['en' => 'a carry bag included', 'de' => 'eine Tragetasche im Lieferumfang', 'pl' => 'torba transportowa w zestawie'],
            ],
            'categories' => [
                'backpacks' => [
                    'name' => ['en' => 'Backpacks', 'de' => 'Rucksäcke', 'pl' => 'Plecaki'],
                    'price' => [19, 249],
                    'colors' => ['black', 'grey', 'olive', 'navy', 'red', 'orange'],
                    'materials' => ['nylon', 'polyester'],
                    'types' => [
                        ['en' => 'Hiking Backpack 30 l', 'de' => 'Wanderrucksack 30 l', 'pl' => 'Plecak turystyczny 30 l'],
                        ['en' => 'Laptop Backpack', 'de' => 'Laptoprucksack', 'pl' => 'Plecak na laptopa'],
                        ['en' => 'Daypack 20 l', 'de' => 'Tagesrucksack 20 l', 'pl' => 'Plecak miejski 20 l'],
                    ],
                ],
                'tents' => [
                    'name' => ['en' => 'Tents', 'de' => 'Zelte', 'pl' => 'Namioty'],
                    'price' => [49, 699],
                    'colors' => ['green', 'olive', 'orange', 'grey'],
                    'materials' => ['nylon', 'polyester'],
                    'types' => [
                        ['en' => '2-Person Tent', 'de' => '2-Personen-Zelt', 'pl' => 'Namiot 2-osobowy'],
                        ['en' => 'Family Tent', 'de' => 'Familienzelt', 'pl' => 'Namiot rodzinny'],
                        ['en' => 'Ultralight Tent', 'de' => 'Ultraleichtzelt', 'pl' => 'Namiot ultralekki'],
                    ],
                ],
                'bikes' => [
                    'name' => ['en' => 'Bikes', 'de' => 'Fahrräder', 'pl' => 'Rowery'],
                    'price' => [299, 4999],
                    'colors' => ['black', 'grey', 'blue', 'red', 'green'],
                    'materials' => ['aluminium', 'steel'],
                    'types' => [
                        ['en' => 'Mountain Bike', 'de' => 'Mountainbike', 'pl' => 'Rower górski'],
                        ['en' => 'City E-Bike', 'de' => 'City-E-Bike', 'pl' => 'Miejski rower elektryczny'],
                        ['en' => 'Gravel Bike', 'de' => 'Gravelbike', 'pl' => 'Rower gravelowy'],
                        ['en' => 'Kids\' Bike 20"', 'de' => 'Kinderfahrrad 20 Zoll', 'pl' => 'Rower dziecięcy 20"'],
                    ],
                ],
                'yoga-mats' => [
                    'name' => ['en' => 'Yoga & Fitness', 'de' => 'Yoga & Fitness', 'pl' => 'Joga i fitness'],
                    'price' => [12, 149],
                    'colors' => ['pink', 'green', 'blue', 'grey', 'black'],
                    'materials' => ['rubber', 'plastic'],
                    'types' => [
                        ['en' => 'Yoga Mat 6 mm', 'de' => 'Yogamatte 6 mm', 'pl' => 'Mata do jogi 6 mm'],
                        ['en' => 'Adjustable Dumbbells', 'de' => 'Verstellbare Kurzhanteln', 'pl' => 'Regulowane hantle'],
                        ['en' => 'Resistance Bands Set', 'de' => 'Widerstandsbänder-Set', 'pl' => 'Zestaw gum oporowych'],
                    ],
                ],
            ],
        ],

        'furniture' => [
            'name' => ['en' => 'Furniture', 'de' => 'Möbel', 'pl' => 'Meble'],
            'features' => [
                ['en' => 'tool-free assembly', 'de' => 'werkzeuglose Montage', 'pl' => 'montaż bez narzędzi'],
                ['en' => 'FSC-certified wood', 'de' => 'FSC-zertifiziertes Holz', 'pl' => 'drewno z certyfikatem FSC'],
                ['en' => 'removable, washable covers', 'de' => 'abnehmbare, waschbare Bezüge', 'pl' => 'zdejmowane pokrowce do prania'],
                ['en' => 'free delivery to your room', 'de' => 'kostenlose Lieferung bis in die Wohnung', 'pl' => 'darmowa dostawa do mieszkania'],
                ['en' => 'a ten-year guarantee', 'de' => 'zehn Jahre Garantie', 'pl' => 'dziesięć lat gwarancji'],
            ],
            'categories' => [
                'sofas' => [
                    'name' => ['en' => 'Sofas', 'de' => 'Sofas', 'pl' => 'Sofy'],
                    'price' => [299, 2999],
                    'colors' => ['grey', 'beige', 'navy', 'green', 'brown'],
                    'materials' => ['fabric', 'velvet', 'leather'],
                    'types' => [
                        ['en' => '3-Seater Sofa', 'de' => '3-Sitzer-Sofa', 'pl' => 'Sofa 3-osobowa'],
                        ['en' => 'Corner Sofa', 'de' => 'Ecksofa', 'pl' => 'Narożnik'],
                        ['en' => 'Sofa Bed', 'de' => 'Schlafsofa', 'pl' => 'Sofa z funkcją spania'],
                    ],
                ],
                'office-chairs' => [
                    'name' => ['en' => 'Office Chairs', 'de' => 'Bürostühle', 'pl' => 'Krzesła biurowe'],
                    'price' => [79, 1199],
                    'colors' => ['black', 'grey', 'white', 'blue'],
                    'materials' => ['mesh', 'fabric', 'leather'],
                    'types' => [
                        ['en' => 'Ergonomic Office Chair', 'de' => 'Ergonomischer Bürostuhl', 'pl' => 'Ergonomiczne krzesło biurowe'],
                        ['en' => 'Gaming Chair', 'de' => 'Gaming-Stuhl', 'pl' => 'Fotel gamingowy'],
                        ['en' => 'Kneeling Chair', 'de' => 'Kniestuhl', 'pl' => 'Krzesło klęcznikowe'],
                    ],
                ],
                'desks' => [
                    'name' => ['en' => 'Desks', 'de' => 'Schreibtische', 'pl' => 'Biurka'],
                    'price' => [89, 1299],
                    'colors' => ['white', 'black', 'brown', 'grey'],
                    'materials' => ['oak', 'steel'],
                    'types' => [
                        ['en' => 'Standing Desk', 'de' => 'Höhenverstellbarer Schreibtisch', 'pl' => 'Biurko z regulacją wysokości'],
                        ['en' => 'Corner Desk', 'de' => 'Eckschreibtisch', 'pl' => 'Biurko narożne'],
                        ['en' => 'Writing Desk', 'de' => 'Schreibtisch', 'pl' => 'Biurko'],
                    ],
                ],
                'lamps' => [
                    'name' => ['en' => 'Lamps', 'de' => 'Lampen', 'pl' => 'Lampy'],
                    'price' => [15, 399],
                    'colors' => ['black', 'white', 'brown', 'yellow', 'green'],
                    'materials' => ['steel', 'glass', 'oak'],
                    'types' => [
                        ['en' => 'LED Desk Lamp', 'de' => 'LED-Schreibtischlampe', 'pl' => 'Lampka biurkowa LED'],
                        ['en' => 'Floor Lamp', 'de' => 'Stehlampe', 'pl' => 'Lampa podłogowa'],
                        ['en' => 'Pendant Light', 'de' => 'Pendelleuchte', 'pl' => 'Lampa wisząca'],
                    ],
                ],
            ],
        ],

        'garden' => [
            'name' => ['en' => 'Garden & DIY', 'de' => 'Garten & Heimwerken', 'pl' => 'Ogród i majsterkowanie'],
            'features' => [
                ['en' => 'a brushless motor', 'de' => 'ein bürstenloser Motor', 'pl' => 'silnik bezszczotkowy'],
                ['en' => 'two 18 V batteries included', 'de' => 'zwei 18-V-Akkus im Lieferumfang', 'pl' => 'dwa akumulatory 18 V w zestawie'],
                ['en' => 'a sturdy carry case', 'de' => 'ein robuster Transportkoffer', 'pl' => 'solidna walizka transportowa'],
                ['en' => 'low noise operation', 'de' => 'ein leiser Betrieb', 'pl' => 'cicha praca'],
                ['en' => 'a three-year warranty', 'de' => 'drei Jahre Garantie', 'pl' => 'trzy lata gwarancji'],
            ],
            'categories' => [
                'power-tools' => [
                    'name' => ['en' => 'Power Tools', 'de' => 'Elektrowerkzeuge', 'pl' => 'Elektronarzędzia'],
                    'price' => [39, 599],
                    'colors' => ['green', 'blue', 'red', 'yellow', 'orange'],
                    'materials' => ['plastic', 'steel'],
                    'types' => [
                        ['en' => 'Cordless Drill Driver', 'de' => 'Akku-Bohrschrauber', 'pl' => 'Wiertarko-wkrętarka akumulatorowa'],
                        ['en' => 'Impact Driver', 'de' => 'Schlagschrauber', 'pl' => 'Zakrętarka udarowa'],
                        ['en' => 'Angle Grinder', 'de' => 'Winkelschleifer', 'pl' => 'Szlifierka kątowa'],
                        ['en' => 'Circular Saw', 'de' => 'Kreissäge', 'pl' => 'Pilarka tarczowa'],
                    ],
                ],
                'lawn-mowers' => [
                    'name' => ['en' => 'Lawn Mowers', 'de' => 'Rasenmäher', 'pl' => 'Kosiarki'],
                    'price' => [99, 1999],
                    'colors' => ['green', 'red', 'orange', 'black'],
                    'materials' => ['steel', 'plastic'],
                    'types' => [
                        ['en' => 'Cordless Lawn Mower', 'de' => 'Akku-Rasenmäher', 'pl' => 'Kosiarka akumulatorowa'],
                        ['en' => 'Robotic Lawn Mower', 'de' => 'Mähroboter', 'pl' => 'Robot koszący'],
                        ['en' => 'Petrol Lawn Mower', 'de' => 'Benzin-Rasenmäher', 'pl' => 'Kosiarka spalinowa'],
                    ],
                ],
                'garden-furniture' => [
                    'name' => ['en' => 'Garden Furniture', 'de' => 'Gartenmöbel', 'pl' => 'Meble ogrodowe'],
                    'price' => [49, 1499],
                    'colors' => ['grey', 'brown', 'black', 'green', 'beige'],
                    'materials' => ['oak', 'steel', 'aluminium', 'plastic'],
                    'types' => [
                        ['en' => 'Garden Bench', 'de' => 'Gartenbank', 'pl' => 'Ławka ogrodowa'],
                        ['en' => 'Patio Dining Set', 'de' => 'Gartenmöbel-Set', 'pl' => 'Zestaw mebli ogrodowych'],
                        ['en' => 'Sun Lounger', 'de' => 'Sonnenliege', 'pl' => 'Leżak ogrodowy'],
                    ],
                ],
            ],
        ],
    ];

    /**
     * @return non-empty-list<string>
     */
    public static function colors(): array
    {
        return self::COLORS;
    }

    /**
     * @return non-empty-list<string>
     */
    public static function materials(): array
    {
        return self::MATERIALS;
    }

    /**
     * @return non-empty-list<string>
     */
    public static function series(): array
    {
        return self::SERIES;
    }

    /**
     * @return non-empty-list<string>
     */
    public static function seriesSuffixes(): array
    {
        return self::SERIES_SUFFIXES;
    }

    /**
     * @return array<string, non-empty-list<string>>
     */
    public static function brands(): array
    {
        return self::BRANDS;
    }

    /**
     * @return array<string, array{
     *     name: array{en: string, de: string, pl: string},
     *     features: non-empty-list<array{en: string, de: string, pl: string}>,
     *     categories: array<string, array{
     *         name: array{en: string, de: string, pl: string},
     *         price: array{int, int},
     *         colors: non-empty-list<string>,
     *         materials: non-empty-list<string>,
     *         types: non-empty-list<array{en: string, de: string, pl: string}>,
     *     }>,
     * }>
     */
    public static function departments(): array
    {
        return self::DEPARTMENTS;
    }
}
