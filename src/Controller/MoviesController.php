<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Exception\NotFoundException;

class MoviesController extends AppController
{
    /**
     * @return array<int, array<string, mixed>>
     */
    private function getMovies(): array
    {
        return [
            [
                'slug' => 'wicked',
                'title' => 'Wicked',
                'poster' => 'posters/wicked.jpg',
                'poster_alt' => 'Poster for Wicked showing the two lead characters against a dramatic fantasy backdrop.',
                'caption_types' => ['Open Captions'],
                'summary' => 'A visually rich musical fantasy with selected captioned screenings for subtitle-dependent viewers.',
                'synopsis' => 'Elphaba and Glinda form an unlikely friendship before their paths diverge in Oz. This title is presented in the full version with clear, easy-to-scan caption information and a dedicated details page.',
                'cinemas' => [
                    'HOYTS Melbourne Central',
                    'Village Jam Factory',
                ],
                'language' => 'English',
                'runtime' => '160 minutes',
                'booking_url' => 'https://hearandsee.com.au/',
            ],
            [
                'slug' => 'inside-out-2',
                'title' => 'Inside Out 2',
                'poster' => 'posters/inside-out-2.jpg',
                'poster_alt' => 'Poster for Inside Out 2 featuring colourful animated emotion characters.',
                'caption_types' => ['Open Captions'],
                'summary' => 'A family-friendly animated feature with accessible sessions that are easy to spot in the full view.',
                'synopsis' => 'Riley enters her teenage years as new emotions reshape the control room in her mind. The full version makes it easier for families to browse accessible screenings visually.',
                'cinemas' => [
                    'HOYTS Chadstone',
                    'Village Southland',
                ],
                'language' => 'English',
                'runtime' => '96 minutes',
                'booking_url' => 'https://hearandsee.com.au/',
            ],
            [
                'slug' => 'parasite',
                'title' => 'Parasite',
                'poster' => 'posters/parasite.jpg',
                'poster_alt' => 'Poster for Parasite showing the ensemble cast in a tense outdoor setting.',
                'caption_types' => ['Subtitles'],
                'summary' => 'An acclaimed Korean film presented with subtitles for audiences who rely on readable dialogue.',
                'synopsis' => 'A poor family gradually infiltrates a wealthy household, creating a tense and unpredictable social thriller. The details page gives users a clearer sense of caption format before they proceed.',
                'cinemas' => [
                    'Palace Cinema Como',
                    'Lido Cinemas',
                ],
                'language' => 'Korean',
                'runtime' => '132 minutes',
                'booking_url' => 'https://hearandsee.com.au/',
            ],
            [
                'slug' => 'spirited-away',
                'title' => 'Spirited Away',
                'poster' => 'posters/spirited-away.jpg',
                'poster_alt' => 'Poster for Spirited Away showing Chihiro in front of the illuminated bathhouse.',
                'caption_types' => ['Subtitles'],
                'summary' => 'A beloved Japanese animated classic with subtitled screenings in an accessible entertainment-hub layout.',
                'synopsis' => 'A young girl becomes trapped in a spirit world and must find courage to save her parents. This page helps subtitle-dependent viewers confirm format and browse with less friction.',
                'cinemas' => [
                    'ACMI',
                    'Lido Cinemas',
                ],
                'language' => 'Japanese',
                'runtime' => '125 minutes',
                'booking_url' => 'https://hearandsee.com.au/',
            ],
            [
                'slug' => 'dune-part-two',
                'title' => 'Dune: Part Two',
                'poster' => 'posters/dune-part-two.jpg',
                'poster_alt' => 'Poster for Dune Part Two showing the main characters in desert tones.',
                'caption_types' => ['Open Captions', 'Subtitles'],
                'summary' => 'An epic large-format release where clear caption information helps viewers compare session types quickly.',
                'synopsis' => 'Paul Atreides unites with the Fremen while confronting destiny, power and war. The full version emphasises caption clarity and a richer browsing experience than text-only listings.',
                'cinemas' => [
                    'HOYTS Highpoint',
                    'Village Century City',
                ],
                'language' => 'English',
                'runtime' => '166 minutes',
                'booking_url' => 'https://hearandsee.com.au/',
            ],
            [
                'slug' => 'your-name',
                'title' => 'Your Name',
                'poster' => 'posters/your-name.jpg',
                'poster_alt' => 'Poster for Your Name featuring the two protagonists under a bright sky.',
                'caption_types' => ['Subtitles'],
                'summary' => 'A popular Japanese animated romance surfaced in a poster-based browsing experience rather than a text-only list.',
                'synopsis' => 'Two teenagers mysteriously begin switching bodies and gradually uncover a deeper connection across time. A visual card layout helps users discover films like this more naturally.',
                'cinemas' => [
                    'ACMI',
                    'Cinema Nova',
                ],
                'language' => 'Japanese',
                'runtime' => '106 minutes',
                'booking_url' => 'https://hearandsee.com.au/',
            ],
        ];
    }

    public function view(string $slug): void
    {
        $movie = null;

        foreach ($this->getMovies() as $item) {
            if ($item['slug'] === $slug) {
                $movie = $item;
                break;
            }
        }

        if ($movie === null) {
            throw new NotFoundException('Movie not found.');
        }

        $this->set(compact('movie'));
    }
}
