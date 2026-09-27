<?php

namespace App\Services;

use App\Enums\ModuleEnum;
use App\Enums\Permissions\ExamManagementEnum;
use App\Models\ExamAccessLog;
use App\Utility\Helper;
use Illuminate\Http\Request;

class ExamAccessLogService extends BaseService
{
    public function __construct(protected ExamAccessLog $log) {

        parent::__construct(...Helper::getPermissionArg(ModuleEnum::EXAM_MANAGEMENT));

        $this->model = $log;

        $this->defaultRelations = [
            'exam',
            'student',
        ];
    }

    public function paginateLogs(Request $request) {

        $this->checkPermission(ExamManagementEnum::VIEW_EXAM_ACCESS_LOGS->value);

        $query = $this->model->with($this->defaultRelations);

        /**
         * ?int $examId = null,
         * ?int $studentId = null,
         * ?string $event = null
         */

        $examId = Helper::isNumeric($request->input('exam_id'), false);

        if($examId) {
            $query->where(
                'exam_id',
                $examId
            );
        }

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->whereHas("student", function($q) use ($search) {
                $q->where("first_name", "like", "%".$search."%")
                    ->orWhere("last_name", "like", "%".$search."%")
                    ->orWhere('addmission_number', "=", $search);
            });
        }

        if ($request->filled('event')) {
            
            $event = $request->input("event");

            if(in_array($event, ExamAccessLog::getEventList())){
                $query->where('event',$event);
            }
        }

        $examId = Helper::isNumeric($request->input('exam_id'), false);
        
        if($examId){
            $query->where('exam_id', $examId);
        }

        return $query->latest()->paginate($this->getPerPage($request));
    }
}