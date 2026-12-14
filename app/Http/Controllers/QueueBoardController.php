<?php

namespace App\Http\Controllers;

use App\Services\QueueService;

class QueueBoardController extends Controller
{
    public function show(QueueService $queue){
        return view('queue.board', ['board' => $queue->board()]);
    }

    public function admin(QueueService $queue){
        return view('admin.queue', ['board' => $queue->board()]);
    }

    public function data(QueueService $queue){
        return response()->json(['board' => $queue->board()]);
    }
}
