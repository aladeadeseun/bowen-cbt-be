declare namespace App {
    namespace Enums {
        export type ModuleEnum =
            | ""
            | "Students"
            | "Teachers"
            | "Classes"
            | "Subjects"
            | "Questions"
            | "Exams"
            | "Exam Credentials"
            | "Exam Management"
            | "IP Management"
            | "Results"
            | "Audit"
            | "Users"
            | "Academic Session";
        export type UserType = "student" | "staff" | "admin";
        namespace Permissions {
            export type AcademicSessionEnum =
                | "view academic session"
                | "create academic session"
                | "edit academic session"
                | "set current academic session";
            export type AuditEnum =
                "view audit logs" | "release results" | "download results";
            export type ClassesEnum =
                | "view classes"
                | "create classes"
                | "edit classes"
                | "delete classes";
            export type ExamCredentialEnum =
                | "generate exam credentials"
                | "toggle exam credentials"
                | "view exam credential";
            export type ExamEnum =
                "view exam" | "create exam" | "edit Exam" | "Add Question";
            export type ExamManagementEnum =
                | "re-permit students"
                | "terminate exam attempts"
                | "view exam access logs";
            export type IpManagementEnum = "view ip rules" | "manage ip rules";
            export type QuestionEnum =
                | "view questions"
                | "create questions"
                | "edit questions"
                | "delete questions";
            export type ResultEnum =
                "view results" | "release results" | "download results";
            export type StudentEnum =
                | "view students"
                | "create students"
                | "edit students"
                | "delete students"
                | "promote students";
            export type SubjectEnum =
                | "view subjects"
                | "create subjects"
                | "edit subjects"
                | "delete subjects";
            export type TeacherEnum =
                "view teachers" | "add teachers" | "assign teachers";
            export type UserEnum =
                | "view users"
                | "create users"
                | "edit users"
                | "delete users"
                | "user permissions";
        }
    }
}
