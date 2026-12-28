<?php
// backend/src/controllers/GameController.php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\GameModel;
use App\Models\RankBandModel;

class GameController
{
    public function list(): array
    {
        $model = new GameModel();
        $games = $model->listAll();

        return ['body' => ['games' => $games]];
    }

    public function listLanguages(): array
    {
        $model = new GameModel();
        $languages = $model->listLanguages();

        return ['body' => ['languages' => $languages]];
    }

    public function rankBands(): array
    {
        $model = new RankBandModel();
        $bands = $model->listAll();

        return ['body' => ['rank_bands' => $bands]];
    }
}