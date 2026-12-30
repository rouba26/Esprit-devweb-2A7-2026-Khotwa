<?php
// Goals KHOTWA suggests. None of them asks anyone to stop alcohol or a substance: that is planned with a professional.
// key => [title, why, theme, focus ('' = everyone), size, rhythm, times, ask, question, assessment dimensions]
return [
    // difficult situations
    'map_moments'   => ['Write down three moments when the urge is strongest', 'A moment you can name is easier to prepare for.', 'triggers', '', 'small', 'once', 1, 'note', 'Which moment surprised you most?', 'stress,ennui,pression,frequence'],
    'plan_b'        => ['Prepare a plan B for one difficult moment', 'When it happens, you will not have to think.', 'triggers', '', 'small', 'once', 1, 'note', 'What will you do instead?', 'controle,pression,stress'],
    'say_no'        => ['Practise one sentence to say no', 'Said once out loud, it comes more easily later.', 'triggers', '', 'small', 'once', 1, 'note', 'What is your sentence?', 'pression,social'],
    'other_route'   => ['Take another way past a place that tempts you, for a week', 'A small detour changes an automatic habit.', 'triggers', '', 'medium', 'daily', 5, 'simple', '', 'controle,frequence'],
    'clear_corner'  => ['Clear one corner of the house of reminders', 'What you do not see calls you less.', 'triggers', '', 'small', 'once', 1, 'feeling', '', 'controle,isolement'],
    'after_hard'    => ['After each difficult moment this week, write one line', 'Short notes show what helps you.', 'triggers', '', 'medium', 'daily', 4, 'question', 'What helped, even a little?', 'stress,controle'],
    // cravings and emotions
    'ten_minutes'   => ['When an urge comes, wait ten minutes before deciding', 'Most urges rise, then fall. Ten minutes is often enough to feel it move.', 'cravings', '', 'small', 'daily', 3, 'feeling', '', 'controle,frequence,stress'],
    'breath_night'  => ['Breathe slowly for three minutes before sleep', 'Slow breathing tells the body that the day is over.', 'cravings', '', 'small', 'daily', 5, 'feeling', '', 'stress,maintien'],
    'name_it'       => ['Name what you feel, once a day', 'Tired, angry, bored, alone: each one needs something different.', 'cravings', '', 'medium', 'daily', 7, 'question', 'What was today’s word?', 'stress,ennui,isolement'],
    'urge_card'     => ['Make a card for strong moments', 'Three things that calm you, one person to call, kept in your pocket.', 'cravings', '', 'small', 'once', 1, 'simple', '', 'controle,stress'],
    'cold_water'    => ['Try cold water on your face when an urge is strong', 'It gives the body a small reset.', 'cravings', '', 'small', 'once', 1, 'question', 'Did it change anything?', 'controle'],
    'three_songs'   => ['Choose three songs for difficult evenings', 'Ready before you need them.', 'cravings', '', 'small', 'once', 1, 'note', 'Which one comes first?', 'ennui,stress,isolement'],
    // tobacco
    'first_later'   => ['Move the first cigarette fifteen minutes later', 'The first one of the day is often the most automatic.', 'triggers', 'tabac', 'small', 'daily', 5, 'simple', '', 'frequence,controle'],
    'smoke_diary'   => ['Note the time of each cigarette for three days', 'You will see which ones you barely notice.', 'progress', 'tabac', 'small', 'daily', 3, 'question', 'Which one could you skip?', 'frequence'],
    'no_smoke_room' => ['Choose one room where you never smoke', 'It gives your body one place to rest.', 'healthy', 'tabac', 'medium', 'daily', 7, 'simple', '', 'frequence,controle'],
    'ask_tobacco'   => ['Ask a doctor or pharmacist about help for tobacco', 'Patches, gum or advice can make it easier. They can tell you what suits you.', 'care', 'tabac', 'small', 'once', 1, 'simple', '', 'maintien,controle'],
    // alcohol and other substances: noticing, safety and support, never stopping alone
    'drink_diary'   => ['Note what you drink and when, for five days', 'Without judging. It is useful to you and to a professional.', 'progress', 'alcool', 'small', 'daily', 5, 'question', 'What did you notice?', 'frequence,controle'],
    'water_between' => ['Keep a glass of water next to you in the evening', 'It slows the evening down and helps you sleep.', 'healthy', 'alcool', 'small', 'daily', 4, 'simple', '', 'frequence,controle'],
    'alcohol_talk'  => ['Talk with a doctor before changing how much you drink', 'If you drink every day, stopping suddenly can be dangerous. A doctor can plan it safely with you.', 'care', 'alcool', 'small', 'once', 1, 'simple', '', 'frequence,consequences,controle'],
    'evening_plan'  => ['Plan one evening with something you enjoy and no pressure to drink', 'A cinema, a walk, a meal with someone you trust.', 'activity', 'alcool', 'medium', 'once', 1, 'question', 'How was the evening?', 'social,ennui,pression'],
    'use_diary'     => ['Note the moments when you want to use, for five days', 'Without judging. The pattern is what matters.', 'progress', 'drogues', 'small', 'daily', 5, 'question', 'What did you notice?', 'frequence,controle'],
    'substance_talk'=> ['Talk with a professional before changing or stopping', 'Some substances need medical help to reduce safely. You should not have to do it alone.', 'care', 'drogues', 'small', 'once', 1, 'simple', '', 'frequence,consequences,controle'],
    'not_alone'     => ['Tell one person you trust where you are and how you feel this week', 'Being alone makes a hard moment more dangerous.', 'support', 'drogues', 'small', 'once', 1, 'feeling', '', 'isolement,consequences'],
    'safe_number'   => ['Save the emergency number 190 and one trusted person', 'Two contacts you will not have to look for.', 'care', '', 'small', 'once', 1, 'simple', '', 'consequences,isolement'],
    // behaviours
    'screen_bed'    => ['Charge the phone outside the bedroom', 'Nights and first minutes of the day become yours again.', 'routine', 'autre', 'medium', 'daily', 7, 'feeling', '', 'controle,ennui'],
    'pause_buy'     => ['Wait a full day before you bet, buy or install', 'A day gives the first impulse time to pass.', 'cravings', 'autre', 'medium', 'daily', 5, 'simple', '', 'controle,frequence'],
    'app_away'      => ['Move the app that takes most of your time off the first screen', 'One more gesture is sometimes enough to change your mind.', 'triggers', 'autre', 'small', 'once', 1, 'simple', '', 'controle'],
    'money_help'    => ['Ask someone you trust to help you keep an eye on money', 'You decide what you share with them.', 'support', 'autre', 'medium', 'once', 1, 'feeling', '', 'consequences,controle'],
    // healthier habits
    'walk_small'    => ['Walk for fifteen minutes', 'It gives restless energy somewhere to go.', 'healthy', '', 'small', 'daily', 3, 'feeling', '', 'activite,stress,ennui'],
    'walk_week'     => ['Walk four times this week', 'Regular walking helps sleep and mood.', 'healthy', '', 'medium', 'daily', 4, 'simple', '', 'activite,stress'],
    'real_meal'     => ['Sit down for one real meal a day', 'Hunger can feel a lot like an urge.', 'healthy', '', 'medium', 'daily', 5, 'simple', '', 'maintien'],
    'water_glass'   => ['Drink a glass of water when you wake up', 'A small kind thing before anything else.', 'healthy', '', 'small', 'daily', 5, 'simple', '', 'maintien'],
    'move_month'    => ['Move your body once a week for a month', 'Swimming, football, dancing at home: it all counts.', 'healthy', '', 'big', 'weekly', 4, 'question', 'What did you do?', 'activite,ennui'],
    // things to enjoy
    'old_hobby'     => ['Go back to something you used to like', 'Twenty minutes is enough to remember.', 'activity', '', 'small', 'once', 1, 'question', 'How did it feel?', 'ennui,activite'],
    'make_something'=> ['Make something with your hands', 'Cook, draw, repair, plant. Busy hands calm a busy head.', 'activity', '', 'small', 'once', 1, 'note', 'What did you make?', 'ennui,stress'],
    'new_place'     => ['Visit a place in your city you have never seen', 'New places have no old habits attached.', 'activity', '', 'medium', 'once', 1, 'note', 'Where did you go?', 'ennui,isolement'],
    'empty_hour'    => ['Fill your emptiest hour with something you choose', 'Plan it now for the hour you usually find longest.', 'activity', '', 'medium', 'daily', 4, 'question', 'What did you put there?', 'ennui,frequence'],
    'learn_month'   => ['Learn something a little each week for a month', 'A song, a recipe, a few words of a language.', 'activity', '', 'big', 'weekly', 4, 'note', 'What did you learn this week?', 'ennui,activite'],
    // seeing progress
    'three_good'    => ['Write three things that went well today', 'The mind keeps bad news more easily. This helps the balance.', 'progress', '', 'small', 'daily', 3, 'note', 'Which one matters most?', 'maintien,stress'],
    'letter_me'     => ['Write a few lines to yourself for a difficult day', 'You can keep them in the time capsule of KHOTWA.', 'progress', '', 'small', 'once', 1, 'simple', '', 'maintien'],
    'look_back'     => ['Once a week, look at what changed', 'Small changes are easy to miss when you live inside them.', 'progress', '', 'big', 'weekly', 4, 'question', 'What is different from last week?', 'maintien'],
    'my_reason'     => ['Put your reason somewhere you see it every day', 'A photo, a word, a date.', 'progress', '', 'small', 'once', 1, 'note', 'Where did you put it?', 'maintien,controle'],
    // people
    'one_message'   => ['Send a message to someone who does you good', 'You do not have to explain anything.', 'support', '', 'small', 'once', 1, 'simple', '', 'isolement,social'],
    'tell_someone'  => ['Tell one person what you are working on', 'Choose someone who listens more than they judge.', 'support', '', 'medium', 'once', 1, 'feeling', '', 'isolement,pression'],
    'group_read'    => ['Read one conversation in a KHOTWA circle', 'You can stay silent. Reading is already taking part.', 'support', '', 'small', 'once', 1, 'simple', '', 'isolement,social'],
    'share_meal'    => ['Share a meal with someone this week', 'Being with people is also care.', 'support', '', 'medium', 'once', 1, 'question', 'Who was with you?', 'isolement'],
    // professionals
    'three_questions'=> ['Write three questions for a professional', 'It is easier to talk when the first words are ready.', 'care', '', 'small', 'once', 1, 'simple', '', 'consequences,controle'],
    'look_pros'     => ['Look at the professionals on KHOTWA', 'Just look. You can decide later.', 'care', '', 'small', 'once', 1, 'simple', '', 'consequences,frequence'],
    'go_appointment'=> ['Go to one appointment with a professional', 'Asking for help is also a step.', 'care', '', 'medium', 'once', 1, 'feeling', '', 'consequences,controle,frequence'],
    // daily rhythm
    'same_bed'      => ['Go to bed at about the same time for five nights', 'Rested days have fewer strong urges.', 'routine', '', 'medium', 'daily', 5, 'feeling', '', 'stress,maintien'],
    'morning_first' => ['Begin the day with one gesture that is yours', 'Open the window, make the bed, stretch.', 'routine', '', 'small', 'daily', 4, 'simple', '', 'maintien,ennui'],
    'evening_close' => ['Close the day with five quiet minutes', 'No screen, no task.', 'routine', '', 'small', 'daily', 4, 'feeling', '', 'stress'],
    'month_rhythm'  => ['Keep one small habit every week for a month', 'Choose a habit so small that a bad week does not stop it.', 'routine', '', 'big', 'weekly', 4, 'question', 'What made it possible?', 'maintien'],
];
