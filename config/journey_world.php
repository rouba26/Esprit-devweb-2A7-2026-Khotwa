<?php
// Recovery Journey, "My world": everything a person can choose or receive.
return [
    'lands' => [
        'meadow'   => ['Meadow', 'Soft hills, round trees and wild flowers.'],
        'forest'   => ['Forest', 'Tall pines, moss and quiet shade.'],
        'coast'    => ['Coast', 'Warm sand, palms and open sea.'],
        'mountain' => ['Mountain', 'High air, stone peaks and fir trees.'],
        'oasis'    => ['Oasis', 'Golden dunes, olive trees and a green hollow.'],
    ],
    'homes' => [
        'cottage' => 'Cottage', 'dar' => 'White dar', 'cabin' => 'Glass cabin',
        'treehouse' => 'Treehouse', 'lighthouse' => 'Lighthouse', 'mushroom' => 'Mushroom house',
    ],
    'roofs' => ['terracotta' => 'Terracotta', 'teal' => 'Teal', 'navy' => 'Navy', 'honey' => 'Honey', 'rose' => 'Rose', 'moss' => 'Moss'],
    'doors' => ['teal' => 'Teal', 'blue' => 'Blue', 'orange' => 'Orange', 'red' => 'Red', 'yellow' => 'Yellow', 'plum' => 'Plum'],
    'walls' => ['cream' => 'Cream', 'sage' => 'Sage', 'sky' => 'Sky', 'rose' => 'Rose', 'night' => 'Night blue', 'clay' => 'Clay'],
    'seasons' => ['auto' => 'As it is outside', 'spring' => 'Spring', 'summer' => 'Summer', 'autumn' => 'Autumn', 'winter' => 'Winter'],
    'weathers' => ['auto' => 'Calm', 'wind' => 'Windy', 'rain' => 'Rain', 'mist' => 'Mist', 'snow' => 'Snow'],
    'skies' => ['auto' => 'As it is now', 'dawn' => 'Dawn', 'day' => 'Day', 'sunset' => 'Sunset', 'night' => 'Night'],
    // the first four can be chosen on day one and swapped at any time; the others arrive as gifts
    'companions' => [
        'cat' => 'Cat', 'rabbit' => 'Rabbit', 'dog' => 'Puppy', 'fennec' => 'Fennec',
        'owl' => 'Owl', 'turtle' => 'Turtle', 'hedgehog' => 'Hedgehog', 'deer' => 'Fawn', 'moss' => 'Mossling', 'nour' => 'Nour, a small light',
    ],
    'starters' => ['cat', 'rabbit', 'dog', 'fennec'],
    // key => [name, family, indoors]
    'things' => [
        'bench' => ['Bench', 'start', 0], 'lamp' => ['Street lamp', 'start', 0], 'mailbox' => ['Letter box', 'start', 0], 'bed' => ['Flower bed', 'start', 0], 'signpost' => ['Signpost', 'start', 0],
        'sofa' => ['Sofa', 'start', 1], 'rug' => ['Round rug', 'start', 1], 'lantern' => ['Floor lamp', 'start', 1], 'fig' => ['Fig plant', 'start', 1],
        'swing' => ['Garden swing', 'decor', 0], 'hammock' => ['Hammock', 'decor', 0], 'campfire' => ['Campfire', 'decor', 0], 'lights' => ['String of lights', 'decor', 0], 'picnic' => ['Picnic', 'decor', 0],
        'windmill' => ['Windmill', 'decor', 0], 'well' => ['Stone well', 'decor', 0], 'telescope' => ['Telescope', 'decor', 0], 'tent' => ['Tent', 'decor', 0], 'kite' => ['Kite', 'decor', 0],
        'gazebo' => ['Garden pavilion', 'decor', 0], 'bridge' => ['Red bridge', 'decor', 0], 'fountain' => ['Fountain', 'decor', 0], 'arch' => ['Rose arch', 'decor', 0],
        'glasshouse' => ['Glasshouse', 'home', 0], 'studio' => ['Small studio', 'home', 0], 'terrace' => ['Terrace', 'home', 0], 'turret' => ['Tower room', 'home', 0],
        'sleep' => ['Bed', 'home', 1], 'reading' => ['Reading chair', 'home', 1], 'desk' => ['Writing desk', 'home', 1], 'fireplace' => ['Fireplace', 'home', 1], 'piano' => ['Piano', 'home', 1], 'records' => ['Record player', 'home', 1], 'aquarium' => ['Aquarium', 'home', 1],
        'olive' => ['Olive tree', 'nature', 0], 'cherry' => ['Blossom tree', 'nature', 0], 'pond' => ['Lily pond', 'nature', 0], 'hives' => ['Beehives', 'nature', 0], 'sunflowers' => ['Sunflowers', 'nature', 0],
        'wishing' => ['Ribbon tree', 'nature', 0], 'toadstools' => ['Night toadstools', 'nature', 0], 'crystal' => ['Light crystals', 'nature', 0],
    ],
    // where the first objects stand: [x, z, turn]
    'start_places' => ['bench' => [3.5, 1.1, -.6], 'lamp' => [-1, .55, 0], 'sofa' => [-.3, -1.3, 0], 'rug' => [0, .5, 0], 'lantern' => [1.2, -1.9, 0], 'fig' => [-2.95, -2.1, 0]],
    // visitors come by themselves as steps are finished; the order inside each group is different for everyone
    'visitors' => [['butterflies', 'snail', 'ducks', 'robin'], ['fireflies', 'stork'], ['balloon', 'whale']],
    'visitor_at' => [1, 2, 4, 6, 9, 12, 16, 20],
    'visitor_text' => [
        'butterflies' => ['Butterflies', 'They found your flowers.'], 'snail' => ['A snail', 'It is in no hurry either.'], 'ducks' => ['A family of ducks', 'They circle the island and come back.'],
        'robin' => ['A robin', 'It built a nest near the path. There are two eggs.'], 'fireflies' => ['Fireflies', 'They come out when it gets dark.'], 'stork' => ['A stork', 'It chose your roof.'],
        'balloon' => ['A hot-air balloon', 'Someone waves from the basket.'], 'whale' => ['A sky whale', 'It carries a small garden on its back.'],
    ],
    // small things to find in the grass, with something to try
    'finds' => [
        'shell' => ['A shell', 'Breathe out slowly, as long as a wave.'], 'feather' => ['A feather', 'Drop your shoulders. Then a little more.'], 'bottle' => ['A message in a bottle', 'It says: write one line to yourself for a hard evening.'],
        'key' => ['A small key', 'Name one door you closed for a good reason.'], 'marble' => ['A glass marble', 'Look around and name five things you can see.'], 'acorn' => ['An acorn', 'Drink a glass of water, slowly.'],
        'button' => ['A lost button', 'Is there someone you could send a short message to?'], 'star' => ['A fallen star', 'Remember one evening that went well.'],
    ],
    // the four shores: stones needed, name, text
    'places' => [
        'wood' => [3, 'The Whispering Wood', 'Tall trees, a great stump with a tiny door, and mushrooms that glow.'],
        'cove' => [4, 'Lantern Cove', 'A tent, a fire, a hammock and a boat that waits.'],
        'heights' => [5, 'The High Garden', 'A waterfall, a pool and a telescope.'],
        'gate' => [6, 'The Old Gate', 'A stone ring with moving light. You can step through it.'],
    ],
    'themes' => [
        'triggers' => 'Difficult situations', 'cravings' => 'Cravings and emotions', 'healthy' => 'Healthier habits', 'activity' => 'Things I like to do',
        'progress' => 'Seeing my progress', 'support' => 'People around me', 'care' => 'Professionals', 'routine' => 'Daily rhythm',
    ],
    'focuses' => ['tabac' => 'Tobacco', 'alcool' => 'Alcohol', 'drogues' => 'Other substances', 'autre' => 'Screens, gambling or another habit', 'none' => 'I would rather not say'],
];
