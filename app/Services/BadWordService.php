<?php

     namespace App\Services;

     use Illuminate\Support\Facades\Config;

     class BadWordService
     {
         /**
          * Cek apakah teks mengandung bad word (case-insensitive)
          */
         public function containsBadWord(string $text): bool
         {
             $badWords = Config::get('badwords.words', []);
             $lowerText = strtolower($text);

             foreach ($badWords as $badWord) {
                 if (str_contains($lowerText, strtolower($badWord))) {
                     return true;
                 }
             }

             return false;
         }
     }
