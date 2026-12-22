<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The project form now sends by itself. Texts already changed in the admin are kept. */
class UpdateProjectFormTexts extends Migration
{
    private const TEXTS = [
        'button_label' => ['Continue to contact', 'Send project enquiry'],
        'hint' => ['Next, add your name and contact details so we can reply.', 'Your details go straight to our team.'],
    ];

    public function up()
    {
        $this->replace(0, 1);
    }

    public function down()
    {
        $this->replace(1, 0);
    }

    private function replace(int $from, int $to): void
    {
        foreach (DB::table('page_sections')->where('type', 'estimator')->get() as $section) {
            $update = [];
            foreach (['content', 'draft_content'] as $column) {
                $content = json_decode((string) $section->$column, true);
                if (!is_array($content)) {
                    continue;
                }
                foreach (self::TEXTS as $key => $texts) {
                    if (($content[$key] ?? null) === $texts[$from]) {
                        $content[$key] = $texts[$to];
                    }
                }
                $update[$column] = json_encode($content);
            }
            if ($update) {
                DB::table('page_sections')->where('id', $section->id)->update($update);
            }
        }
    }
}
