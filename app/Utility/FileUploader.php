<?php

namespace App\Utility;

use Illuminate\Support\Str;

class FileUploader
{
	public static function doUpload(mixed $file, string $dir, string | null $name = null, string | null $stub = null)
	{
		if (is_null($name) || $name == "") {
			$name = Str::uuid() . "." . $file->getClientOriginalExtension();
			if ($stub) {
				$name = "{$stub}_{$name}";
			}
		} else {
			if (strpos($name, "/") > -1) {
				$name = explode("/", $name);
				$name = $name[(count($name) - 1)];
			}
		}

		//$dir = ;
		//$path = storage_path($dir);
		$file->storeAs($dir, $name, "public");

		return "{$dir}/$name";
		//$file->move($destinationPath, $destinationPath);
	}

	public static function deleteFile(string | array $doc, $type = null)
	{

		if (is_null($type) && !$doc) {
			return false;
		} else if (is_array($doc) && isset($doc[$type])) {
			$doc = $doc[$type];
		}

		if (!is_string($doc)) {
			return false;
		}

		//newly2
		$pathStrStub = storage_path("app/public/" . $doc);
		//check if file exists
		if (file_exists($pathStrStub)) {
			//trye to delete it
			try {
				unlink($pathStrStub);
				return true;
			} catch (\Exception $e) {
				return false;
			}
		}
		return false;
		//end 
	}

	static function getFileUploadUrl(string $uploadTypeWithName)
	{
		return route(
			"serve_uploaded_file",
			explode("/", $uploadTypeWithName)
		);
	}
}
