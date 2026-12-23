<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class TenangMenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = [
            // BITE'S
            ['category' => "BITE'S", 'barcode' => 'TN-BIT-001', 'name' => 'Chicken Karage', 'price' => 38000, 'description' => 'Deep fried crispy chicken with ponzu sauce'],
            ['category' => "BITE'S", 'barcode' => 'TN-BIT-002', 'name' => 'BBQ Corn Ribs', 'price' => 25000, 'description' => 'Grill corn with bbq sauce served with sour cream'],
            ['category' => "BITE'S", 'barcode' => 'TN-BIT-003', 'name' => 'Nacos', 'price' => 38000, 'description' => 'Corn chip, chicken, paprika, onion, tomato and sour cream'],
            ['category' => "BITE'S", 'barcode' => 'TN-BIT-004', 'name' => "Sharing Bite's", 'price' => 50000, 'description' => 'Chicken wing, calamari ring, crispy chicken, French fries'],
            ['category' => "BITE'S", 'barcode' => 'TN-BIT-005', 'name' => 'Cheese Chicken Wing', 'price' => 40000, 'description' => 'Fried chicken wing loaded cheese sauce and fries'],
            ['category' => "BITE'S", 'barcode' => 'TN-BIT-006', 'name' => 'French Fries', 'price' => 25000, 'description' => 'Deep fried shoestring potato served with tomato sauce'],

            // SALAD
            ['category' => 'SALAD', 'barcode' => 'TN-SAL-001', 'name' => 'Chicken Caesar Salad', 'price' => 55000, 'description' => 'Grilled chicken tenderloin, baby romaine, sweet corn, cherry tomato, egg, crispy bacon, garlic and parmesan cheese'],
            ['category' => 'SALAD', 'barcode' => 'TN-SAL-002', 'name' => 'Salmon Avocado Salad', 'price' => 65000, 'description' => 'Fresh salmon, avocado, cucumber, mix lettuce, onion, black olive, cherry tomato and ginger dressing'],
            ['category' => 'SALAD', 'barcode' => 'TN-SAL-003', 'name' => 'Thai Green Papaya Salad', 'price' => 50000, 'description' => 'Fresh green papaya, carrot, coriander leaf, cherry tomato, peanut, prawn and thai dressing'],

            // BURGER / PANINI
            ['category' => 'BURGER / PANINI', 'barcode' => 'TN-BRG-001', 'name' => 'Cheese and Chezy Burger', 'price' => 60000, 'description' => 'Milk bun, grilled premium beef patty, tomato, melted cheese, caramel onion, American cheese, pickle, lettuce and fries'],
            ['category' => 'BURGER / PANINI', 'barcode' => 'TN-BRG-002', 'name' => 'Bad Bunny Burger', 'price' => 55000, 'description' => 'Crispy chicken, lettuce, tomato, caramel onion, pickle, crispy bacon, American cheese and fries'],
            ['category' => 'BURGER / PANINI', 'barcode' => 'TN-BRG-003', 'name' => 'Tuna Melt Panini', 'price' => 50000, 'description' => 'Baked tuna mix with onion, slice tomato, mozzarella cheese served with mix salad'],
            ['category' => 'BURGER / PANINI', 'barcode' => 'TN-BRG-004', 'name' => 'Grilled Chicken Panini', 'price' => 45000, 'description' => 'Grilled chicken tenderloin, crispy lettuce, tomato, melted cheese served with mix salad'],

            // PASTA
            ['category' => 'PASTA', 'barcode' => 'TN-PST-001', 'name' => 'Spaghetty Carbonara', 'price' => 60000, 'description' => 'Sautéed onion garlic, bacon, mushroom, creamy sauce, garlic bread and parmesan cheese'],
            ['category' => 'PASTA', 'barcode' => 'TN-PST-002', 'name' => 'Spaghetty Spicy Chicken', 'price' => 55000, 'description' => 'Grilled chicken tenderloin, Napoli sauce, basil, chili flakes, garlic bread and parmesan cheese'],
            ['category' => 'PASTA', 'barcode' => 'TN-PST-003', 'name' => 'Spaghetty Aglio e Olio', 'price' => 50000, 'description' => 'Sautéed garlic, grilled chicken, cherry tomato, chili flakes, black olive, crispy bacon, crispy garlic and parmesan cheese'],

            // PIZZA
            ['category' => 'PIZZA', 'barcode' => 'TN-PIZ-001', 'name' => 'Creamy Chicken Mushroom Pizza', 'price' => 65000, 'description' => 'Home made creamy sauce, chicken bbq, mushroom, onion on top mozzarella cheese'],
            ['category' => 'PIZZA', 'barcode' => 'TN-PIZ-002', 'name' => 'Hawaiyan Pizza', 'price' => 60000, 'description' => 'Napoli sauce, ham, bacon, paprika, onion, pineapple, basil, cherry tomato and mozzarella cheese'],
            ['category' => 'PIZZA', 'barcode' => 'TN-PIZ-003', 'name' => 'Chezy Meat Lover', 'price' => 70000, 'description' => 'Napoli sauce, ham, bacon, chicken bbq, paprika, onion, black olive, American cheese, and mozzarella cheese'],

            // MAIN
            ['category' => 'MAIN', 'barcode' => 'TN-MAN-001', 'name' => 'Nasi Goreng TE_NANG', 'price' => 45000, 'description' => 'Stir fried rice with vegetables, egg, choices of meat, crackers, fried shallot and sweet spicy sauce'],
            ['category' => 'MAIN', 'barcode' => 'TN-MAN-002', 'name' => 'Pad Thai', 'price' => 45000, 'description' => 'Stir fried rice noodles with egg, dried shrimp, bean sprout, tamarin sauce and crackers'],
            ['category' => 'MAIN', 'barcode' => 'TN-MAN-003', 'name' => 'Grilled Chicken Mushroom', 'price' => 50000, 'description' => 'Grilled chicken tenderloin, mash potato, sautéed vegetables and mushroom sauce'],
            ['category' => 'MAIN', 'barcode' => 'TN-MAN-004', 'name' => 'Chicken Parmigiana', 'price' => 50000, 'description' => 'Fried crispy chicken with mozzarella cheese, mash potato, sautéed vegetables and mushroom sauce'],
            ['category' => 'MAIN', 'barcode' => 'TN-MAN-005', 'name' => 'Grilled BBQ Pork Ribs', 'price' => 70000, 'description' => 'Grilled bbq pork ribs, mix salad, French fries and bbq sauce'],
            ['category' => 'MAIN', 'barcode' => 'TN-MAN-006', 'name' => 'Chicken Curry', 'price' => 45000, 'description' => 'Chicken, potato, onion, paprika, basil, crackers, served with steam rice or lontong'],
            ['category' => 'MAIN', 'barcode' => 'TN-MAN-007', 'name' => 'Ayam Srosob', 'price' => 55000, 'description' => 'Balinese traditional spice mix with chicken, cucumber, cracker served with steam rice'],

            // DESSERT
            ['category' => 'DESSERT', 'barcode' => 'TN-DES-001', 'name' => 'Sweet Waffle', 'price' => 45000, 'description' => 'Shop waffle, ice cream, maple syrup, fresh fruit, crumble and icing sugar'],
            ['category' => 'DESSERT', 'barcode' => 'TN-DES-002', 'name' => 'Kaya Frentoast', 'price' => 40000, 'description' => 'Pan fried toast, dipped in a butter of egg, maple syrup, fresh fruit, icing sugar and ice cream'],
            ['category' => 'DESSERT', 'barcode' => 'TN-DES-003', 'name' => 'Pisang Goreng', 'price' => 30000, 'description' => 'Fried banana crispy, palm sugar, cheddar cheese and ice cream'],

            // VEGETARIAN FOOD
            ['category' => 'VEGETARIAN FOOD', 'barcode' => 'TN-VEG-001', 'name' => 'Gado-Gado', 'price' => 40000, 'description' => 'Potato, roll vegetables, boiled egg, tofu, tempe, cherry tomato, emping and peanut sauce'],
            ['category' => 'VEGETARIAN FOOD', 'barcode' => 'TN-VEG-002', 'name' => 'Vegetarian Fried Rice', 'price' => 55000, 'description' => 'Stir fried rice with vegetables, Indonesian curry, egg, emping, crackers, fried shallot and sweet spicy sauce'],
            ['category' => 'VEGETARIAN FOOD', 'barcode' => 'TN-VEG-003', 'name' => 'Vegetable Curry', 'price' => 45000, 'description' => 'Assorted balinese curry, paprika, mushroom, carrot, onion, basil and steam rice'],
            ['category' => 'VEGETARIAN FOOD', 'barcode' => 'TN-VEG-004', 'name' => 'Vegetarian Pizza', 'price' => 50000, 'description' => 'Home made Napoli sauce, basil, tomato, onion, paprika, mushroom, cherry tomato and mozzarella cheese'],
            ['category' => 'VEGETARIAN FOOD', 'barcode' => 'TN-VEG-005', 'name' => 'Margarita Pizza', 'price' => 45000, 'description' => 'Home made Napoli sauce, tomato, basil, black olive, parmesan cheese and mozzarella cheese'],
            ['category' => 'VEGETARIAN FOOD', 'barcode' => 'TN-VEG-006', 'name' => 'Vegetable Spring Roll', 'price' => 30000, 'description' => 'Deep fried crispy vegetables roll with sweet sour sauce'],
            ['category' => 'VEGETARIAN FOOD', 'barcode' => 'TN-VEG-007', 'name' => 'Corn Cream Soup', 'price' => 35000, 'description' => 'Boiled of sweet corn with creamy sauce and parsley'],

            // DRINK
            ['category' => 'DRINK', 'barcode' => 'TN-DRK-001', 'name' => 'Young Coconut', 'price' => 25000, 'description' => 'Fresh young coconut'],

            // TEA
            ['category' => 'TEA', 'barcode' => 'TN-TEA-001', 'name' => 'Leci Ice Tea', 'price' => 25000, 'description' => 'Iced lychee tea'],
            ['category' => 'TEA', 'barcode' => 'TN-TEA-002', 'name' => 'Peach Ice Tea', 'price' => 25000, 'description' => 'Iced peach tea'],
            ['category' => 'TEA', 'barcode' => 'TN-TEA-003', 'name' => 'Lemon Ice Tea', 'price' => 25000, 'description' => 'Iced lemon tea'],
            ['category' => 'TEA', 'barcode' => 'TN-TEA-004', 'name' => 'Ice Tea', 'price' => 20000, 'description' => 'Classic iced tea'],

            // SHOP DRINK
            ['category' => 'SHOP DRINK', 'barcode' => 'TN-SHP-001', 'name' => 'Mineral Water', 'price' => 15000, 'description' => 'Bottled mineral water'],
            ['category' => 'SHOP DRINK', 'barcode' => 'TN-SHP-002', 'name' => 'Equil', 'price' => 25000, 'description' => 'Equil natural mineral water'],
            ['category' => 'SHOP DRINK', 'barcode' => 'TN-SHP-003', 'name' => 'Coke', 'price' => 18000, 'description' => 'Coca-Cola'],
            ['category' => 'SHOP DRINK', 'barcode' => 'TN-SHP-004', 'name' => 'Diet Cok', 'price' => 18000, 'description' => 'Diet Coke'],
            ['category' => 'SHOP DRINK', 'barcode' => 'TN-SHP-005', 'name' => 'Sprite', 'price' => 18000, 'description' => 'Sprite'],
            ['category' => 'SHOP DRINK', 'barcode' => 'TN-SHP-006', 'name' => 'Soda Water', 'price' => 18000, 'description' => 'Sparkling soda water'],
            ['category' => 'SHOP DRINK', 'barcode' => 'TN-SHP-007', 'name' => 'Tonic Water', 'price' => 18000, 'description' => 'Tonic water'],

            // SMOOTHIES
            ['category' => 'SMOOTHIES', 'barcode' => 'TN-SMT-001', 'name' => 'Manggo Berries Smhooties', 'price' => 35000, 'description' => 'Mango and berries blended smoothie'],
            ['category' => 'SMOOTHIES', 'barcode' => 'TN-SMT-002', 'name' => 'Mix Berries Smhooties', 'price' => 35000, 'description' => 'Mixed berries blended smoothie'],
            ['category' => 'SMOOTHIES', 'barcode' => 'TN-SMT-003', 'name' => 'Choco Nana Smhooties', 'price' => 35000, 'description' => 'Chocolate and banana blended smoothie'],

            // FRESH JUICE
            ['category' => 'FRESH JUICE', 'barcode' => 'TN-JUC-001', 'name' => 'Fresh Juice (Mango / Banana / Orange / Pineapple / Water Melon)', 'price' => 35000, 'description' => 'Freshly pressed fruit juice: Manggo / Banana / Orange / Pineapple / Water Melon'],

            // HEALTHY JUICE
            ['category' => 'HEALTHY JUICE', 'barcode' => 'TN-HLJ-001', 'name' => 'Carrot Orange', 'price' => 35000, 'description' => 'Carrot, orange, ginger, lemon, honey'],
            ['category' => 'HEALTHY JUICE', 'barcode' => 'TN-HLJ-002', 'name' => 'Green Detox', 'price' => 38000, 'description' => 'Cucumber, celery, green apple, mint, lemon, honey'],
            ['category' => 'HEALTHY JUICE', 'barcode' => 'TN-HLJ-003', 'name' => 'Red Booster', 'price' => 35000, 'description' => 'Beetroot, carrot, green apple, orange, honey'],

            // MILK SHAKE
            ['category' => 'MILK SHAKE', 'barcode' => 'TN-MLK-001', 'name' => 'Vanilla Orea', 'price' => 35000, 'description' => 'Vanilla Oreo milkshake'],
            ['category' => 'MILK SHAKE', 'barcode' => 'TN-MLK-002', 'name' => 'Chocolate Brownis', 'price' => 35000, 'description' => 'Chocolate brownie milkshake'],
            ['category' => 'MILK SHAKE', 'barcode' => 'TN-MLK-003', 'name' => 'Mix Berrys', 'price' => 35000, 'description' => 'Mixed berries milkshake'],

            // MOCKTAIL
            ['category' => 'MOCKTAIL', 'barcode' => 'TN-MCK-001', 'name' => 'Kintamani Mojiti', 'price' => 35000, 'description' => 'Refreshing Kintamani mojito mocktail'],
            ['category' => 'MOCKTAIL', 'barcode' => 'TN-MCK-002', 'name' => 'Mango Passion', 'price' => 35000, 'description' => 'Mango passion fruit mocktail'],
            ['category' => 'MOCKTAIL', 'barcode' => 'TN-MCK-003', 'name' => 'Lime Squash', 'price' => 35000, 'description' => 'Fresh lime squash mocktail'],

            // YAKULT SERIES
            ['category' => 'YAKULT SERIES', 'barcode' => 'TN-YAK-001', 'name' => 'Strawberry Yakult Refresh', 'price' => 25000, 'description' => 'Strawberry puree sirup, soda, yakult'],
            ['category' => 'YAKULT SERIES', 'barcode' => 'TN-YAK-002', 'name' => 'Orange Mango Refresh', 'price' => 25000, 'description' => 'Mango puree sirup, Yakult, soda, orange'],
            ['category' => 'YAKULT SERIES', 'barcode' => 'TN-YAK-003', 'name' => 'Creamy Mango Yakult', 'price' => 25000, 'description' => 'Mango puree sirup, fresh milk, yakul, cream'],

            // COFFEE (ICE / HOT)
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-001', 'name' => 'Espresso (Hot)', 'price' => 20000, 'description' => 'Hot espresso shot'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-002', 'name' => 'Long Black (Ice)', 'price' => 30000, 'description' => 'Iced long black coffee'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-003', 'name' => 'Long Black (Hot)', 'price' => 28000, 'description' => 'Hot long black coffee'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-004', 'name' => 'Americano (Ice)', 'price' => 30000, 'description' => 'Iced americano coffee'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-005', 'name' => 'Americano (Hot)', 'price' => 28000, 'description' => 'Hot americano coffee'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-006', 'name' => 'Cappuccino (Ice)', 'price' => 30000, 'description' => 'Iced cappuccino'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-007', 'name' => 'Cappuccino (Hot)', 'price' => 28000, 'description' => 'Hot cappuccino'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-008', 'name' => 'Mocha (Ice)', 'price' => 30000, 'description' => 'Iced cafe mocha'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-009', 'name' => 'Mocha (Hot)', 'price' => 28000, 'description' => 'Hot cafe mocha'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-010', 'name' => 'Flat White (Ice)', 'price' => 30000, 'description' => 'Iced flat white'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-011', 'name' => 'Flat White (Hot)', 'price' => 28000, 'description' => 'Hot flat white'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-012', 'name' => 'Latte (Ice)', 'price' => 30000, 'description' => 'Iced caffe latte'],
            ['category' => 'COFFEE', 'barcode' => 'TN-COF-013', 'name' => 'Latte (Hot)', 'price' => 28000, 'description' => 'Hot caffe latte'],

            // COFFEE FLAVOUR
            ['category' => 'COFFEE FLAVOUR', 'barcode' => 'TN-CFL-001', 'name' => 'Vanilla Latte (Ice)', 'price' => 30000, 'description' => 'Iced vanilla latte'],
            ['category' => 'COFFEE FLAVOUR', 'barcode' => 'TN-CFL-002', 'name' => 'Vanilla Latte (Hot)', 'price' => 29000, 'description' => 'Hot vanilla latte'],
            ['category' => 'COFFEE FLAVOUR', 'barcode' => 'TN-CFL-003', 'name' => 'Hazelnut Latte (Ice)', 'price' => 30000, 'description' => 'Iced hazelnut latte'],
            ['category' => 'COFFEE FLAVOUR', 'barcode' => 'TN-CFL-004', 'name' => 'Hazelnut Latte (Hot)', 'price' => 29000, 'description' => 'Hot hazelnut latte'],
            ['category' => 'COFFEE FLAVOUR', 'barcode' => 'TN-CFL-005', 'name' => 'Caramel Latte (Ice)', 'price' => 30000, 'description' => 'Iced caramel latte'],
            ['category' => 'COFFEE FLAVOUR', 'barcode' => 'TN-CFL-006', 'name' => 'Caramel Latte (Hot)', 'price' => 29000, 'description' => 'Hot caramel latte'],
            ['category' => 'COFFEE FLAVOUR', 'barcode' => 'TN-CFL-007', 'name' => 'Butter Scoot (Ice)', 'price' => 30000, 'description' => 'Iced butterscotch coffee'],

            // SIGNATURE TE_NANG
            ['category' => 'SIGNATURE TE_NANG', 'barcode' => 'TN-SIG-001', 'name' => 'Mont Blanc', 'price' => 35000, 'description' => 'Espresso, orange juce, fresh milk, cream, vanilla sirup'],
            ['category' => 'SIGNATURE TE_NANG', 'barcode' => 'TN-SIG-002', 'name' => 'Santai Cold Sunrise', 'price' => 35000, 'description' => 'Espresso, coconute water, caramel sirup, cream, fresh milk, strawberry sirup'],
            ['category' => 'SIGNATURE TE_NANG', 'barcode' => 'TN-SIG-003', 'name' => 'Dirty Latte', 'price' => 35000, 'description' => 'Homead fresh milk, espresso'],
            ['category' => 'SIGNATURE TE_NANG', 'barcode' => 'TN-SIG-004', 'name' => 'Tiramisu Cream Chesse', 'price' => 35000, 'description' => 'Espresso, fresh milk, salt, brown sugar, cream, vanilla sirup'],

            // MATCHA FLAVOR
            ['category' => 'MATCHA FLAVOR', 'barcode' => 'TN-MTC-001', 'name' => 'Creamy Matcha Latte', 'price' => 35000, 'description' => 'Matcha powder, fresh milk, vanilla sirup, cream'],
            ['category' => 'MATCHA FLAVOR', 'barcode' => 'TN-MTC-002', 'name' => 'Cloudy Matcha', 'price' => 35000, 'description' => 'Matcha powder, fresh milk, cream, coconut water'],
            ['category' => 'MATCHA FLAVOR', 'barcode' => 'TN-MTC-003', 'name' => 'Strawberry Matcha', 'price' => 35000, 'description' => 'Matcha powder, strawberry jam, strawberry sirup, cream, fresh milk'],
            ['category' => 'MATCHA FLAVOR', 'barcode' => 'TN-MTC-004', 'name' => 'Ube Matcha Latte', 'price' => 35000, 'description' => 'Matcha powder, taro, fresh milk, cream, simple sirup'],
            ['category' => 'MATCHA FLAVOR', 'barcode' => 'TN-MTC-005', 'name' => 'Matcha Tonic', 'price' => 35000, 'description' => 'Matcha powder, lemon juce, simple sirup, soda'],

            // BEER
            ['category' => 'BEER', 'barcode' => 'TN-BER-001', 'name' => 'Small Bintang', 'price' => 35000, 'description' => 'Small Bintang beer'],
            ['category' => 'BEER', 'barcode' => 'TN-BER-002', 'name' => 'Bintang Redler', 'price' => 35000, 'description' => 'Bintang Radler'],
        ];

        $catCache = [];

        foreach ($menu as $item) {
            $catName = $item['category'];
            if (! isset($catCache[$catName])) {
                $cat = Category::firstOrCreate(['name' => $catName]);
                $catCache[$catName] = $cat->id;
            }

            Product::updateOrCreate(
                ['barcode' => $item['barcode']],
                [
                    'category_id' => $catCache[$catName],
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'stock' => 100,
                    'is_active' => true,
                ]
            );
        }
    }
}
