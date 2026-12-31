<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Services\FundraisingService;
use App\Services\InstallService;
use App\Services\JourneyService;
use App\Services\MosaicService;
use App\Services\ReservationService;
use App\Services\SponsorBoardService;
use App\Services\SponsorLogoService;
use App\View;

final class PublicController
{
    public function home(): void
    {
        (new ReservationService())->expireStale();
        $mosaic = new MosaicService();
        $announcements = Database::all('SELECT * FROM announcements WHERE is_published = 1 ORDER BY published_at DESC LIMIT 3');
        $announcements = array_values(array_filter($announcements, static fn(array $item): bool => !is_placeholder_announcement($item)));
        $sponsorBoard = (new SponsorBoardService())->board();
        View::render('pages/home', [
            'title' => 'Home',
            'fund' => (new FundraisingService())->summary(),
            'announcements' => $announcements,
            'mosaicConfig' => $mosaic->config(),
            'mosaicTiles' => $mosaic->tilesForPublic(),
            'sponsorBoard' => $sponsorBoard,
            'smallerRows' => (new SponsorBoardService())->smallerRows($sponsorBoard['smaller']),
        ]);
    }

    public function journey(): void
    {
        View::render('pages/journey', [
            'title' => 'The Journey to Italy',
            'journey' => (new JourneyService())->overview(),
            'board' => journey_sponsorship_board(),
        ]);
    }

    public function team(): void
    {
        $players = Database::all('SELECT * FROM team_members WHERE is_published = 1 AND role = "player" ORDER BY sort_order, id');
        $staff = Database::all('SELECT * FROM team_members WHERE is_published = 1 AND role IN ("coach","staff") ORDER BY sort_order, id');
        View::render('pages/team', [
            'title' => 'Meet the Team',
            'page' => public_page_copy(
                'team',
                'Meet the team',
                'SPVC U17 Yellow is a youth volleyball team from Grande Prairie travelling to Italy. Player names, photos, and profiles will appear here once they are ready to share.'
            ),
            'players' => array_values(array_filter($players, static fn(array $member): bool => !is_placeholder_team_member($member))),
            'staff' => array_values(array_filter($staff, static fn(array $member): bool => !is_placeholder_team_member($member))),
        ]);
    }

    public function why(): void
    {
        View::render('pages/why', [
            'title' => 'Why Italy',
            'page' => public_page_copy(
                'why',
                'Why Italy',
                'SPVC U17 Yellow is travelling from Grande Prairie to Italy to play internationally, share a cultural experience, and grow as teammates.'
            ),
        ]);
    }

    public function italy(): void
    {
        redirect('/why', 301);
    }

    public function sponsor(): void
    {
        $page = public_page_copy(
            'sponsor',
            'Why sponsor us',
            'Local businesses and individuals can support SPVC U17 Yellow through mosaic tiles, named journey sponsorships, and direct donations. Larger sponsorship conversations can start from the contact page.'
        );
        $page['body'] = str_replace(
            'mosaic tiles, journey segments, and direct donations',
            'mosaic tiles, named journey sponsorships, and direct donations',
            (string) $page['body']
        );
        $sponsorBoard = (new SponsorBoardService())->board();
        View::render('pages/sponsor', [
            'title' => 'Why Sponsor Us',
            'page' => $page,
            'sponsors' => $sponsorBoard['all'],
            'sponsorBoard' => $sponsorBoard,
            'smallerRows' => (new SponsorBoardService())->smallerRows($sponsorBoard['smaller']),
        ]);
    }

    public function sponsors(): void
    {
        $this->sponsor();
    }

    public function contact(): void
    {
        View::render('pages/contact', [
            'title' => 'Contact',
            'page' => public_page_copy(
                'contact',
                'Get involved',
                'Use the form to ask about sponsorship, volunteering, or the trip.'
            ),
        ]);
    }

    public function contactSubmit(): void
    {
        require_post_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $body === '') {
            flash('error', 'Please complete every field with a valid email address.');
            redirect('/contact');
        }
        Database::insert(
            'INSERT INTO contact_messages (name, email, subject, body, created_at) VALUES (?, ?, ?, ?, NOW())',
            [$name, $email, $subject, $body]
        );
        flash('success', 'Thank you. Your message has been received.');
        redirect('/contact');
    }

    public function donate(): void
    {
        View::render('pages/donate', [
            'title' => 'Donate',
            'fund' => (new FundraisingService())->summary(),
        ]);
    }

    public function installForm(): void
    {
        if (installed()) {
            redirect('/');
        }
        View::render('pages/install', ['title' => 'Install'], 'plain');
    }

    public function installSubmit(): void
    {
        require_post_csrf();
        if (installed()) {
            redirect('/');
        }
        $token = (string) ($_POST['setup_token'] ?? '');
        if (!hash_equals((string) config('app.setup_token'), $token)) {
            flash('error', 'The setup token did not match.');
            redirect('/install');
        }
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
            flash('error', 'Use a valid email and a password of at least 10 characters.');
            redirect('/install');
        }
        if (!is_file(PUBLIC_ROOT . '/config.php')) {
            flash('error', 'Create config.php from config.example.php before installing.');
            redirect('/install');
        }
        try {
            (new InstallService())->install($email, $password, trim((string) ($_POST['name'] ?? 'Administrator')));
        } catch (\Throwable $e) {
            flash('error', 'Install failed: ' . $e->getMessage());
            redirect('/install');
        }
        flash('success', 'The site is installed. Sign in to administration.');
        redirect('/admin/login');
    }
}
