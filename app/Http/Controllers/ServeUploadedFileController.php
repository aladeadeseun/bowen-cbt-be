<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ServeUploadedFileController extends Controller
{
    private function fileServerHelper(string $which, string $filename){
        //get path
        $path = storage_path("app/public/{$which}/{$filename}");

        //if path exists
        if (file_exists($path)) {
            return response()->file($path);
        }
        //return 404 if path not found
        return response("", 404);
    }

    public function serveQuestionImage(Request $request, string $which, string $filename)
    {
        //get user id from session
        $user = $request->user();
        
        return $this->fileServerHelper($which, $filename);
    }
}
