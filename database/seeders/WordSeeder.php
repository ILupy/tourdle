<?php

namespace Database\Seeders;

use App\Enums\WordCategory;
use App\Models\Word;
use Illuminate\Database\Seeder;

class WordSeeder extends Seeder
{
    /**
     * Simple (A1-A2) English tourism and hotel vocabulary of at most nine letters. Every word has one simple
     * English hint, its Turkish translation and an example sentence (which
     * contains the word) shown once the game is over.
     *
     * @var array<string, array{category: WordCategory, hint: string, translation: string, example: string}>
     */
    public const WORDS = [
        // Front Office
        'RECEPTION' => ['category' => WordCategory::FrontOffice, 'translation' => 'resepsiyon', 'example' => 'Please leave your key at reception.', 'hint' => 'The front desk of a hotel. Guests arrive here first.'],
        'CHECKIN' => ['category' => WordCategory::FrontOffice, 'translation' => 'otele giriş (check-in)', 'example' => 'Check-in is at two o\'clock.', 'hint' => 'When you arrive, you do this at the front desk.'],
        'CHECKOUT' => ['category' => WordCategory::FrontOffice, 'translation' => 'otelden çıkış (check-out)', 'example' => 'Check-out is at twelve o\'clock.', 'hint' => 'You do this when you leave the hotel and pay.'],
        'BOOKING' => ['category' => WordCategory::FrontOffice, 'translation' => 'rezervasyon', 'example' => 'I have a booking for two nights.', 'hint' => 'You make it before you arrive to keep a room.'],
        'GUEST' => ['category' => WordCategory::FrontOffice, 'translation' => 'misafir, konuk', 'example' => 'Every guest gets a welcome drink.', 'hint' => 'A person who stays at a hotel.'],
        'PASSPORT' => ['category' => WordCategory::FrontOffice, 'translation' => 'pasaport', 'example' => 'Can I see your passport, please?', 'hint' => 'You show it at check-in and at the airport.'],
        'NAME' => ['category' => WordCategory::FrontOffice, 'translation' => 'isim', 'example' => 'What is your name, please?', 'hint' => 'What people call you.'],
        'FORM' => ['category' => WordCategory::FrontOffice, 'translation' => 'form', 'example' => 'Please fill in this form.', 'hint' => 'A paper you write your details on.'],
        'DESK' => ['category' => WordCategory::FrontOffice, 'translation' => 'masa, banko', 'example' => 'Please wait at the front desk.', 'hint' => 'People work at it. Reception has a front one.'],
        'WELCOME' => ['category' => WordCategory::FrontOffice, 'translation' => 'hoş geldiniz', 'example' => 'Welcome to our hotel!', 'hint' => 'The first nice word you say to a new guest.'],
        'NIGHT' => ['category' => WordCategory::FrontOffice, 'translation' => 'gece', 'example' => 'We want to stay one night.', 'hint' => 'The dark time after the evening.'],
        'FULL' => ['category' => WordCategory::FrontOffice, 'translation' => 'dolu', 'example' => 'Sorry, the hotel is full.', 'hint' => 'No empty rooms left.'],
        'FREE' => ['category' => WordCategory::FrontOffice, 'translation' => 'ücretsiz', 'example' => 'Is breakfast free?', 'hint' => 'It costs no money.'],
        'STAFF' => ['category' => WordCategory::FrontOffice, 'translation' => 'personel', 'example' => 'The hotel staff are very friendly.', 'hint' => 'All the people who work in a hotel.'],
        'MANAGER' => ['category' => WordCategory::FrontOffice, 'translation' => 'müdür', 'example' => 'I would like to speak to the manager.', 'hint' => 'The boss of a hotel or a department.'],
        'BELLBOY' => ['category' => WordCategory::FrontOffice, 'translation' => 'bellboy, komi', 'example' => 'The bellboy carried our bags.', 'hint' => 'He carries guests\' bags to their rooms.'],
        'KEYCARD' => ['category' => WordCategory::FrontOffice, 'translation' => 'kartlı anahtar', 'example' => 'My keycard doesn\'t open the door.', 'hint' => 'A plastic card that opens your hotel room.'],

        // Accommodation
        'HOTEL' => ['category' => WordCategory::Accommodation, 'translation' => 'otel', 'example' => 'We stayed at a small hotel near the beach.', 'hint' => 'A building with many rooms. You sleep here on holiday.'],
        'ROOM' => ['category' => WordCategory::Accommodation, 'translation' => 'oda', 'example' => 'Can I see the room first, please?', 'hint' => 'You sleep in it at a hotel. It has a key.'],
        'BED' => ['category' => WordCategory::Accommodation, 'translation' => 'yatak', 'example' => 'The bed is very big and soft.', 'hint' => 'You sleep in it at night.'],
        'KEY' => ['category' => WordCategory::Accommodation, 'translation' => 'anahtar', 'example' => 'Here is your room key.', 'hint' => 'You open the door with it.'],
        'DOOR' => ['category' => WordCategory::Accommodation, 'translation' => 'kapı', 'example' => 'Please close the door.', 'hint' => 'You open it to go into a room.'],
        'LOBBY' => ['category' => WordCategory::Accommodation, 'translation' => 'lobi', 'example' => 'Let\'s meet in the lobby at nine.', 'hint' => 'The big hall at the hotel entrance. Guests wait here.'],
        'SINGLE' => ['category' => WordCategory::Accommodation, 'translation' => 'tek kişilik', 'example' => 'I\'d like a single room, please.', 'hint' => 'A room for one person.'],
        'DOUBLE' => ['category' => WordCategory::Accommodation, 'translation' => 'çift kişilik', 'example' => 'A double room has one big bed.', 'hint' => 'A room with one big bed for two people.'],
        'TWIN' => ['category' => WordCategory::Accommodation, 'translation' => 'iki ayrı yataklı', 'example' => 'We booked a twin room for two friends.', 'hint' => 'A room with two separate beds.'],
        'SUITE' => ['category' => WordCategory::Accommodation, 'translation' => 'süit oda', 'example' => 'The honeymoon couple booked a suite.', 'hint' => 'A very big and expensive hotel room.'],
        'HOSTEL' => ['category' => WordCategory::Accommodation, 'translation' => 'hostel', 'example' => 'Backpackers often sleep in a hostel.', 'hint' => 'A cheap place to sleep for young travellers.'],
        'BALCONY' => ['category' => WordCategory::Accommodation, 'translation' => 'balkon', 'example' => 'Our room has a balcony.', 'hint' => 'A small outside area of a room, with a view.'],
        'VIEW' => ['category' => WordCategory::Accommodation, 'translation' => 'manzara', 'example' => 'The room has a sea view.', 'hint' => 'What you can see from your window.'],
        'FLOOR' => ['category' => WordCategory::Accommodation, 'translation' => 'kat', 'example' => 'Our room is on the third floor.', 'hint' => 'A level of a building. Take the lift to it.'],
        'LIFT' => ['category' => WordCategory::Accommodation, 'translation' => 'asansör', 'example' => 'Take the lift to the fifth floor.', 'hint' => 'It takes you up and down in a building.'],
        'POOL' => ['category' => WordCategory::Accommodation, 'translation' => 'havuz', 'example' => 'The pool is open until eight.', 'hint' => 'You swim in it at the hotel.'],
        'SPA' => ['category' => WordCategory::Accommodation, 'translation' => 'spa', 'example' => 'She booked a massage at the spa.', 'hint' => 'A place for massage, sauna and relaxing.'],
        'SUNBED' => ['category' => WordCategory::Accommodation, 'translation' => 'şezlong', 'example' => 'Is this sunbed free?', 'hint' => 'You lie on it by the pool or on the beach.'],
        'PARKING' => ['category' => WordCategory::Accommodation, 'translation' => 'otopark', 'example' => 'Is parking free at the hotel?', 'hint' => 'A place to leave your car.'],
        'WIFI' => ['category' => WordCategory::Accommodation, 'translation' => 'kablosuz internet', 'example' => 'What is the wifi password?', 'hint' => 'Free internet without cables. Every guest asks for it.'],
        'TENT' => ['category' => WordCategory::Accommodation, 'translation' => 'çadır', 'example' => 'We put up our tent near the sea.', 'hint' => 'A small cloth house for camping.'],
        'CAMPING' => ['category' => WordCategory::Accommodation, 'translation' => 'kamp yapmak', 'example' => 'We love camping by the sea.', 'hint' => 'Sleeping in a tent in nature.'],

        // Housekeeping
        'TOWEL' => ['category' => WordCategory::Housekeeping, 'translation' => 'havlu', 'example' => 'Here is a clean towel for the pool.', 'hint' => 'You dry your body with it after a shower.'],
        'PILLOW' => ['category' => WordCategory::Housekeeping, 'translation' => 'yastık', 'example' => 'Could I have an extra pillow, please?', 'hint' => 'You put your head on it in bed.'],
        'BLANKET' => ['category' => WordCategory::Housekeeping, 'translation' => 'battaniye', 'example' => 'Could I have an extra blanket?', 'hint' => 'You put it on the bed when it is cold.'],
        'SHEET' => ['category' => WordCategory::Housekeeping, 'translation' => 'çarşaf', 'example' => 'The sheet on my bed is dirty.', 'hint' => 'A thin cloth you put on the bed.'],
        'SOAP' => ['category' => WordCategory::Housekeeping, 'translation' => 'sabun', 'example' => 'There is no soap in the bathroom.', 'hint' => 'You wash your hands with it.'],
        'SHAMPOO' => ['category' => WordCategory::Housekeeping, 'translation' => 'şampuan', 'example' => 'The shampoo smells very nice.', 'hint' => 'You wash your hair with it.'],
        'SHOWER' => ['category' => WordCategory::Housekeeping, 'translation' => 'duş', 'example' => 'The shower is very hot.', 'hint' => 'You stand under the water to wash.'],
        'TOILET' => ['category' => WordCategory::Housekeeping, 'translation' => 'tuvalet', 'example' => 'Where is the toilet, please?', 'hint' => 'WC. Every bathroom has one.'],
        'CLEAN' => ['category' => WordCategory::Housekeeping, 'translation' => 'temiz', 'example' => 'The room is clean and quiet.', 'hint' => 'Not dirty.'],
        'DIRTY' => ['category' => WordCategory::Housekeeping, 'translation' => 'kirli', 'example' => 'My towel is dirty.', 'hint' => 'Not clean.'],
        'LAUNDRY' => ['category' => WordCategory::Housekeeping, 'translation' => 'çamaşırhane', 'example' => 'The laundry service is very fast.', 'hint' => 'Washing and ironing guests\' clothes.'],
        'SLIPPERS' => ['category' => WordCategory::Housekeeping, 'translation' => 'terlik', 'example' => 'Hotel slippers are free to take.', 'hint' => 'Soft shoes you wear in your room.'],

        // Food & Drink
        'BREAKFAST' => ['category' => WordCategory::Gastronomy, 'translation' => 'kahvaltı', 'example' => 'Breakfast is served from seven to ten.', 'hint' => 'The first meal of the day.'],
        'LUNCH' => ['category' => WordCategory::Gastronomy, 'translation' => 'öğle yemeği', 'example' => 'Lunch is at one o\'clock.', 'hint' => 'The meal in the middle of the day.'],
        'DINNER' => ['category' => WordCategory::Gastronomy, 'translation' => 'akşam yemeği', 'example' => 'Dinner is a buffet tonight.', 'hint' => 'The meal in the evening.'],
        'BUFFET' => ['category' => WordCategory::Gastronomy, 'translation' => 'açık büfe', 'example' => 'Dinner is an open buffet.', 'hint' => 'You take the food you want from a long table.'],
        'MENU' => ['category' => WordCategory::Gastronomy, 'translation' => 'menü', 'example' => 'Can I see the menu, please?', 'hint' => 'A list of food and prices in a restaurant.'],
        'WAITER' => ['category' => WordCategory::Gastronomy, 'translation' => 'garson', 'example' => 'The waiter brought our drinks.', 'hint' => 'He brings food to your table in a restaurant.'],
        'CHEF' => ['category' => WordCategory::Gastronomy, 'translation' => 'şef aşçı', 'example' => 'The chef cooks fresh fish every day.', 'hint' => 'The boss cook in a kitchen.'],
        'KITCHEN' => ['category' => WordCategory::Gastronomy, 'translation' => 'mutfak', 'example' => 'The hotel kitchen is very clean.', 'hint' => 'The room where we cook food.'],
        'TABLE' => ['category' => WordCategory::Gastronomy, 'translation' => 'masa', 'example' => 'A table for two, please.', 'hint' => 'In a restaurant, you sit at it.'],
        'ORDER' => ['category' => WordCategory::Gastronomy, 'translation' => 'sipariş', 'example' => 'Are you ready to order?', 'hint' => 'You tell the waiter what you want to eat.'],
        'BILL' => ['category' => WordCategory::Gastronomy, 'translation' => 'hesap', 'example' => 'Can we have the bill, please?', 'hint' => 'At the end of a meal, you pay this.'],
        'TIP' => ['category' => WordCategory::Gastronomy, 'translation' => 'bahşiş', 'example' => 'We left a tip for the waiter.', 'hint' => 'Extra money for a good waiter.'],
        'BEER' => ['category' => WordCategory::Gastronomy, 'translation' => 'bira', 'example' => 'A cold beer, please.', 'hint' => 'A cold drink made from barley. Not for kids.'],
        'WINE' => ['category' => WordCategory::Gastronomy, 'translation' => 'şarap', 'example' => 'Bozcaada wine is famous.', 'hint' => 'A drink made from grapes.'],
        'TEA' => ['category' => WordCategory::Gastronomy, 'translation' => 'çay', 'example' => 'Turkish tea is served in small glasses.', 'hint' => 'Hot drink. Turkish people drink it all day.'],
        'COFFEE' => ['category' => WordCategory::Gastronomy, 'translation' => 'kahve', 'example' => 'Would you like Turkish coffee?', 'hint' => 'A hot brown drink. It wakes you up.'],
        'WATER' => ['category' => WordCategory::Gastronomy, 'translation' => 'su', 'example' => 'A bottle of water, please.', 'hint' => 'You drink it when you are thirsty.'],
        'JUICE' => ['category' => WordCategory::Gastronomy, 'translation' => 'meyve suyu', 'example' => 'Fresh orange juice, please.', 'hint' => 'A drink made from fruit.'],
        'MILK' => ['category' => WordCategory::Gastronomy, 'translation' => 'süt', 'example' => 'Coffee with milk, please.', 'hint' => 'A white drink from cows.'],
        'BREAD' => ['category' => WordCategory::Gastronomy, 'translation' => 'ekmek', 'example' => 'The bread is fresh and warm.', 'hint' => 'We make it from flour.'],
        'EGG' => ['category' => WordCategory::Gastronomy, 'translation' => 'yumurta', 'example' => 'I\'d like a fried egg, please.', 'hint' => 'Chickens give us this.'],
        'CHEESE' => ['category' => WordCategory::Gastronomy, 'translation' => 'peynir', 'example' => 'Ezine white cheese is famous.', 'hint' => 'White or yellow food made from milk.'],
        'OLIVE' => ['category' => WordCategory::Gastronomy, 'translation' => 'zeytin', 'example' => 'Ayvacık is famous for its olive oil.', 'hint' => 'A small green or black fruit. We make oil from it.'],
        'FISH' => ['category' => WordCategory::Gastronomy, 'translation' => 'balık', 'example' => 'The fish is fresh today.', 'hint' => 'It lives in the sea. We often grill it.'],
        'MEAT' => ['category' => WordCategory::Gastronomy, 'translation' => 'et', 'example' => 'I don\'t eat meat.', 'hint' => 'Food from animals, like beef or chicken.'],
        'SALAD' => ['category' => WordCategory::Gastronomy, 'translation' => 'salata', 'example' => 'A green salad, please.', 'hint' => 'A cold dish of tomato, cucumber and lettuce.'],
        'SOUP' => ['category' => WordCategory::Gastronomy, 'translation' => 'çorba', 'example' => 'Lentil soup is very popular.', 'hint' => 'Hot food you eat with a spoon.'],
        'DESSERT' => ['category' => WordCategory::Gastronomy, 'translation' => 'tatlı', 'example' => 'Baklava is my favourite dessert.', 'hint' => 'Sweet food after the main meal. Baklava is one.'],
        'GLASS' => ['category' => WordCategory::Gastronomy, 'translation' => 'bardak', 'example' => 'A glass of water, please.', 'hint' => 'You drink from it.'],
        'PLATE' => ['category' => WordCategory::Gastronomy, 'translation' => 'tabak', 'example' => 'Your plate is empty.', 'hint' => 'You put your food on it.'],
        'SPOON' => ['category' => WordCategory::Gastronomy, 'translation' => 'kaşık', 'example' => 'I need a spoon for my soup.', 'hint' => 'You eat soup with it.'],
        'FORK' => ['category' => WordCategory::Gastronomy, 'translation' => 'çatal', 'example' => 'Can I have a fork, please?', 'hint' => 'You eat salad and pasta with it.'],
        'VEGAN' => ['category' => WordCategory::Gastronomy, 'translation' => 'vegan', 'example' => 'Is this dish vegan?', 'hint' => 'A person who eats no animal food.'],

        // Travel
        'TOURIST' => ['category' => WordCategory::Travel, 'translation' => 'turist', 'example' => 'Every tourist wants to see Troy.', 'hint' => 'A person who visits other places on holiday.'],
        'GUIDE' => ['category' => WordCategory::Travel, 'translation' => 'rehber', 'example' => 'Our guide told us the history of Troy.', 'hint' => 'This person shows the city to tourists.'],
        'TOUR' => ['category' => WordCategory::Travel, 'translation' => 'tur', 'example' => 'We took a boat tour to the islands.', 'hint' => 'A trip to see many places with a guide.'],
        'TRIP' => ['category' => WordCategory::Travel, 'translation' => 'gezi, yolculuk', 'example' => 'Have a nice trip!', 'hint' => 'You go to a place and come back.'],
        'TRAVEL' => ['category' => WordCategory::Travel, 'translation' => 'seyahat etmek', 'example' => 'I love to travel by ship.', 'hint' => 'To go from one place to another place.'],
        'HOLIDAY' => ['category' => WordCategory::Travel, 'translation' => 'tatil', 'example' => 'We are going on holiday in July.', 'hint' => 'Time with no work or school. You rest and have fun.'],
        'MAP' => ['category' => WordCategory::Travel, 'translation' => 'harita', 'example' => 'Can you show me on the map?', 'hint' => 'It shows roads and cities. It helps you find places.'],
        'TICKET' => ['category' => WordCategory::Travel, 'translation' => 'bilet', 'example' => 'A ticket to the museum costs ten euros.', 'hint' => 'You buy it for a bus, a plane or a museum.'],
        'VISA' => ['category' => WordCategory::Travel, 'translation' => 'vize', 'example' => 'Do I need a visa for this country?', 'hint' => 'Some countries ask for it. It lets you enter.'],
        'BAG' => ['category' => WordCategory::Travel, 'translation' => 'çanta', 'example' => 'My bag is very heavy.', 'hint' => 'You carry your things in it.'],
        'LUGGAGE' => ['category' => WordCategory::Travel, 'translation' => 'bagaj, valizler', 'example' => 'Your luggage is too heavy.', 'hint' => 'All your bags when you travel.'],
        'SUITCASE' => ['category' => WordCategory::Travel, 'translation' => 'valiz', 'example' => 'I packed my suitcase last night.', 'hint' => 'A big bag with wheels for your clothes.'],
        'SOUVENIR' => ['category' => WordCategory::Travel, 'translation' => 'hediyelik eşya', 'example' => 'I bought a souvenir for my mother.', 'hint' => 'A small gift you buy on a trip.'],
        'PHOTO' => ['category' => WordCategory::Travel, 'translation' => 'fotoğraf', 'example' => 'Can you take a photo of us?', 'hint' => 'A picture you take with a camera or phone.'],
        'CAMERA' => ['category' => WordCategory::Travel, 'translation' => 'fotoğraf makinesi', 'example' => 'My camera battery is empty.', 'hint' => 'You take pictures with it.'],
        'SUMMER' => ['category' => WordCategory::Travel, 'translation' => 'yaz', 'example' => 'Summer is the busy season for hotels.', 'hint' => 'The hottest season of the year.'],
        'ABROAD' => ['category' => WordCategory::Travel, 'translation' => 'yurt dışı(nda)', 'example' => 'She wants to work abroad.', 'hint' => 'In another country, not in your country.'],
        'AGENCY' => ['category' => WordCategory::Travel, 'translation' => 'acente', 'example' => 'We booked the tour at a travel agency.', 'hint' => 'A company that sells tours and holidays.'],
        'SEASON' => ['category' => WordCategory::Travel, 'translation' => 'sezon, mevsim', 'example' => 'Hotels are full in the high season.', 'hint' => 'Summer, winter, spring and autumn.'],
        'PACKAGE' => ['category' => WordCategory::Travel, 'translation' => 'paket tur', 'example' => 'We bought a package holiday.', 'hint' => 'Flight, hotel and transfer for one price.'],

        // Transport
        'PLANE' => ['category' => WordCategory::Transportation, 'translation' => 'uçak', 'example' => 'The plane lands at ten.', 'hint' => 'It flies in the sky and carries people.'],
        'FLIGHT' => ['category' => WordCategory::Transportation, 'translation' => 'uçuş', 'example' => 'Our flight is one hour late.', 'hint' => 'A trip by plane.'],
        'AIRPORT' => ['category' => WordCategory::Transportation, 'translation' => 'havalimanı', 'example' => 'How do I get to the airport?', 'hint' => 'Planes go up and come down here.'],
        'GATE' => ['category' => WordCategory::Transportation, 'translation' => 'kapı (havalimanı)', 'example' => 'Please go to gate twelve.', 'hint' => 'At the airport, you get on the plane here.'],
        'TAXI' => ['category' => WordCategory::Transportation, 'translation' => 'taksi', 'example' => 'Can you call a taxi for me?', 'hint' => 'A yellow car. You pay the driver to take you.'],
        'BUS' => ['category' => WordCategory::Transportation, 'translation' => 'otobüs', 'example' => 'The bus to Ayvacık leaves at eight.', 'hint' => 'A big vehicle for many people. You wait at a stop.'],
        'CAR' => ['category' => WordCategory::Transportation, 'translation' => 'araba', 'example' => 'We rented a car for the week.', 'hint' => 'Four wheels, an engine and a driver.'],
        'BIKE' => ['category' => WordCategory::Transportation, 'translation' => 'bisiklet', 'example' => 'We rode a bike along the beach.', 'hint' => 'Two wheels, no engine. You ride it.'],
        'BOAT' => ['category' => WordCategory::Transportation, 'translation' => 'tekne', 'example' => 'We rented a boat for the day.', 'hint' => 'It moves on water. It is smaller than a ship.'],
        'FERRY' => ['category' => WordCategory::Transportation, 'translation' => 'feribot', 'example' => 'We took the ferry to Gökçeada.', 'hint' => 'A boat that carries cars and people across the sea.'],
        'STATION' => ['category' => WordCategory::Transportation, 'translation' => 'istasyon, gar', 'example' => 'The bus station is near the hotel.', 'hint' => 'Buses and trains stop here.'],
        'DRIVER' => ['category' => WordCategory::Transportation, 'translation' => 'şoför, sürücü', 'example' => 'The driver will pick you up at the hotel.', 'hint' => 'This person drives a car or a bus.'],
        'TRANSFER' => ['category' => WordCategory::Transportation, 'translation' => 'transfer', 'example' => 'The airport transfer takes one hour.', 'hint' => 'A ride between the airport and the hotel.'],
        'DELAY' => ['category' => WordCategory::Transportation, 'translation' => 'rötar, gecikme', 'example' => 'There is a two-hour delay.', 'hint' => 'When a flight or a bus is late.'],

        // Business & Money
        'MONEY' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'para', 'example' => 'I need some money.', 'hint' => 'You pay with it. Lira is one kind.'],
        'CASH' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'nakit', 'example' => 'Can I pay in cash?', 'hint' => 'Money in coins and notes, not a card.'],
        'CARD' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'kart', 'example' => 'Can I pay by card?', 'hint' => 'A small plastic thing you pay with.'],
        'PAY' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'ödemek', 'example' => 'Where can I pay?', 'hint' => 'You give money for something.'],
        'PRICE' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'fiyat', 'example' => 'What is the price per night?', 'hint' => 'How much money something costs.'],
        'CHEAP' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'ucuz', 'example' => 'This hostel is very cheap.', 'hint' => 'It doesn\'t cost much money.'],
        'EXPENSIVE' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'pahalı', 'example' => 'This hotel is very expensive.', 'hint' => 'It costs a lot of money.'],
        'BANK' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'banka', 'example' => 'The bank opens at nine.', 'hint' => 'You keep your money here.'],
        'RECEIPT' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'fiş, makbuz', 'example' => 'Can I have a receipt, please?', 'hint' => 'A paper you get after you pay.'],
        'DISCOUNT' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'indirim', 'example' => 'Students get a ten percent discount.', 'hint' => 'A lower price than normal.'],
        'REFUND' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'para iadesi', 'example' => 'Can I get a refund?', 'hint' => 'Money you get back.'],
        'CANCEL' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'iptal etmek', 'example' => 'I want to cancel my booking.', 'hint' => 'To say a plan or booking will not happen.'],
        'CUSTOMER' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'müşteri', 'example' => 'The customer is always right.', 'hint' => 'A person who buys something.'],
        'REVIEW' => ['category' => WordCategory::BusinessAndMoney, 'translation' => 'yorum', 'example' => 'Please write a review of our hotel.', 'hint' => 'Guests write it online about a hotel.'],

        // Culture & Heritage
        'MUSEUM' => ['category' => WordCategory::CultureAndHeritage, 'translation' => 'müze', 'example' => 'The Troy Museum is very big.', 'hint' => 'You see old and beautiful things here.'],
        'CASTLE' => ['category' => WordCategory::CultureAndHeritage, 'translation' => 'kale', 'example' => 'Kilitbahir Castle is on the European side.', 'hint' => 'A big old building with strong walls and towers.'],
        'MOSQUE' => ['category' => WordCategory::CultureAndHeritage, 'translation' => 'cami', 'example' => 'Please take off your shoes in the mosque.', 'hint' => 'Muslims pray here. It has a minaret.'],
        'BAZAAR' => ['category' => WordCategory::CultureAndHeritage, 'translation' => 'çarşı, pazar', 'example' => 'You can bargain in the bazaar.', 'hint' => 'An old market with many small shops.'],
        'CARPET' => ['category' => WordCategory::CultureAndHeritage, 'translation' => 'halı', 'example' => 'This carpet is handmade in Ayvacık.', 'hint' => 'You put it on the floor. Some are handmade.'],
        'TEMPLE' => ['category' => WordCategory::CultureAndHeritage, 'translation' => 'tapınak', 'example' => 'The Temple of Athena is in Assos.', 'hint' => 'An old building for gods. Assos has one for Athena.'],
        'RUINS' => ['category' => WordCategory::CultureAndHeritage, 'translation' => 'kalıntılar, harabeler', 'example' => 'We walked around the ruins.', 'hint' => 'The old broken stones of an ancient city.'],
        'MUSIC' => ['category' => WordCategory::CultureAndHeritage, 'translation' => 'müzik', 'example' => 'We listened to Turkish music.', 'hint' => 'Songs and sounds you listen to.'],
        'CULTURE' => ['category' => WordCategory::CultureAndHeritage, 'translation' => 'kültür', 'example' => 'I want to learn about Turkish culture.', 'hint' => 'The art, food and traditions of people.'],

        // Çanakkale
        'TROY' => ['category' => WordCategory::Canakkale, 'translation' => 'Truva', 'example' => 'Troy is a UNESCO World Heritage Site.', 'hint' => 'An old city near Çanakkale with a wooden horse.'],
        'ASSOS' => ['category' => WordCategory::Canakkale, 'translation' => 'Assos (Behramkale)', 'example' => 'Assos is a short drive from Ayvacık.', 'hint' => 'An old town near Ayvacık with the Temple of Athena.'],
        'ISLAND' => ['category' => WordCategory::Canakkale, 'translation' => 'ada', 'example' => 'Gökçeada is a big island.', 'hint' => 'Land with sea all around it. Bozcaada is one.'],
        'BRIDGE' => ['category' => WordCategory::Canakkale, 'translation' => 'köprü', 'example' => 'The bridge in Çanakkale is very long.', 'hint' => 'You cross the sea or a river on it.'],

        // Nature
        'BEACH' => ['category' => WordCategory::Nature, 'translation' => 'plaj, sahil', 'example' => 'Let\'s go to the beach!', 'hint' => 'Sand and sea. People swim and sunbathe here.'],
        'SEA' => ['category' => WordCategory::Nature, 'translation' => 'deniz', 'example' => 'The sea is warm in August.', 'hint' => 'Big, blue and salty water.'],
        'SUN' => ['category' => WordCategory::Nature, 'translation' => 'güneş', 'example' => 'The sun is very hot today.', 'hint' => 'It gives us light and heat in the sky.'],
        'SAND' => ['category' => WordCategory::Nature, 'translation' => 'kum', 'example' => 'The sand is very hot.', 'hint' => 'The beach is full of it. It is soft and yellow.'],
        'SUNSET' => ['category' => WordCategory::Nature, 'translation' => 'gün batımı', 'example' => 'The sunset in Assos is amazing.', 'hint' => 'When the sun goes down in the evening.'],
        'MOUNTAIN' => ['category' => WordCategory::Nature, 'translation' => 'dağ', 'example' => 'Kazdağı is a big mountain.', 'hint' => 'A very, very high hill.'],
        'FOREST' => ['category' => WordCategory::Nature, 'translation' => 'orman', 'example' => 'We walked in the forest.', 'hint' => 'A place with many, many trees.'],
        'WEATHER' => ['category' => WordCategory::Nature, 'translation' => 'hava durumu', 'example' => 'The weather is sunny today.', 'hint' => 'Sunny, rainy, windy or cold?'],
        'HIKING' => ['category' => WordCategory::Nature, 'translation' => 'doğa yürüyüşü', 'example' => 'Hiking on Kazdağı is fun.', 'hint' => 'Walking for a long time in nature.'],
    ];

    /**
     * Remove upcoming words that are no longer in the word bank (and were
     * never played), fill in details of already scheduled words and schedule
     * the remaining words one per day on the first free days from today.
     */
    public function run(): void
    {
        $this->removeOutdatedUpcomingWords();

        $date = today();

        foreach (collect(self::WORDS)->keys()->shuffle() as $word) {
            $details = self::WORDS[$word];
            // Compared in PHP: accent insensitive MySQL collations treat "MENÜ" and "MENU" as equal.
            $existingWords = Word::where('word', $word)->get()->filter(fn (Word $existing): bool => $existing->word === $word);

            if ($existingWords->isNotEmpty()) {
                $existingWords->each->update($details);

                continue;
            }

            while (Word::whereDate('publish_date', $date)->exists()) {
                $date = $date->addDay();
            }

            Word::create(['word' => $word, 'publish_date' => $date, ...$details]);
        }

        $this->fillScheduleGaps();
    }

    /**
     * Delete upcoming, never played words that are not in the word bank
     * anymore or that are scheduled more than once.
     */
    protected function removeOutdatedUpcomingWords(): void
    {
        $scheduledWords = [];

        Word::whereDate('publish_date', '>=', today())
            ->whereDoesntHave('gameLogs')
            ->orderBy('publish_date')
            ->get()
            ->each(function (Word $word) use (&$scheduledWords): void {
                if (! array_key_exists($word->word, self::WORDS) || isset($scheduledWords[$word->word])) {
                    $word->delete();

                    return;
                }

                $scheduledWords[$word->word] = true;
            });
    }

    /**
     * Move the last scheduled (never played) words into empty days so there
     * is a word for every day from today on, including today.
     */
    protected function fillScheduleGaps(): void
    {
        $movableWords = Word::whereDate('publish_date', '>', today())
            ->whereDoesntHave('gameLogs')
            ->orderByDesc('publish_date')
            ->get();

        $date = today();

        foreach ($movableWords as $word) {
            while (Word::whereDate('publish_date', $date)->exists()) {
                $date = $date->addDay();
            }

            if ($date->greaterThanOrEqualTo($word->publish_date)) {
                return;
            }

            $word->update(['publish_date' => $date]);
        }
    }
}
