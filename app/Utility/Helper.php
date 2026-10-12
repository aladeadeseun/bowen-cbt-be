<?php

namespace App\Utility;

use App\Exception\AppException;
use Illuminate\Http\Request;

class Helper{
    static function jsonError (
        string $message,
        int $status = 400,
        array $extra = [],
        array $headers = []
    ) {
        return response()->json(
            array_merge([
                'success' => false,
                'message' => $message,
            ], $extra),
            $status,
            $headers
        );
    }

    static function getPermissionArg(mixed $module){
        
        $request = request();

        return [
            $module->value,
            $request->attributes->get("perm", []),
            $request->user()->user_type
        ];
    }

    public static function isNumeric(mixed $id, ?bool $throwException=true)
	{
		//If the argument is array
		if(is_array($id)){
			//store the value to be sent back to client
			$output = [];

			foreach($id as $i){
				$i = trim($i);
				
				if(!$i) continue;

				if (!is_numeric($i)) {
                    if($throwException)
					    throw new AppException("Invalid param or qiery {$i}");
                    return false;
				}
				$output[] = intval($i);
			}
			return $output;
		}//end if(is_array(id))

		if (!is_numeric($id)) {
			if($throwException)
                throw new AppException("Invalid param or qiery {$id}");
            return false;
		}
		return intval($id);
	}

    static function convertToUpperCase(mixed $str, bool $throwError = false)
    {
        if ((is_string($str))) return strtoupper(trim($str));

        if ($throwError) throw new \Exception("Argument to this utility function must be a string");

        return $str;
    }
}