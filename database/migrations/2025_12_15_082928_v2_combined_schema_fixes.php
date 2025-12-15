<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /**
         * #2 - utxvj_pm_user_data_projects:
         * Fix invalid/zero dates WITHOUT violating NOT NULL constraint
         */
        if (Schema::hasTable('utxvj_pm_user_data_projects')) {

            $dbName = DB::connection()->getDatabaseName();
            $sentinel = '1000-01-01'; // extremely unlikely real project date

            $startNullableRow = DB::selectOne("
                SELECT IS_NULLABLE AS is_nullable
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = ?
                  AND TABLE_NAME = 'utxvj_pm_user_data_projects'
                  AND COLUMN_NAME = 'start_date'
                LIMIT 1
            ", [$dbName]);

            $endNullableRow = DB::selectOne("
                SELECT IS_NULLABLE AS is_nullable
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = ?
                  AND TABLE_NAME = 'utxvj_pm_user_data_projects'
                  AND COLUMN_NAME = 'end_date'
                LIMIT 1
            ", [$dbName]);

            $startIsNullable = $startNullableRow && strtoupper($startNullableRow->is_nullable ?? '') === 'YES';
            $endIsNullable   = $endNullableRow && strtoupper($endNullableRow->is_nullable ?? '') === 'YES';

            // If column is NOT NULL, we temporarily replace invalid values with a valid sentinel date.
            // If it IS nullable, we can directly set invalid values to NULL.
            $startFixValue = $startIsNullable ? "NULL" : "'" . $sentinel . "'";
            $endFixValue   = $endIsNullable ? "NULL" : "'" . $sentinel . "'";

            DB::statement("
                UPDATE utxvj_pm_user_data_projects
                SET start_date = {$startFixValue}
                WHERE start_date IS NOT NULL
                AND (
                        CAST(start_date AS CHAR) = '0000-00-00'
                    OR SUBSTRING(CAST(start_date AS CHAR), 6, 2) = '00'
                    OR SUBSTRING(CAST(start_date AS CHAR), 9, 2) = '00'
                    OR CAST(SUBSTRING(CAST(start_date AS CHAR), 6, 2) AS UNSIGNED) > 12
                    OR CAST(SUBSTRING(CAST(start_date AS CHAR), 9, 2) AS UNSIGNED) > 31
                )
            ");

            DB::statement("
                UPDATE utxvj_pm_user_data_projects
                SET end_date = {$endFixValue}
                WHERE end_date IS NOT NULL
                AND (
                        CAST(end_date AS CHAR) = '0000-00-00'
                    OR SUBSTRING(CAST(end_date AS CHAR), 6, 2) = '00'
                    OR SUBSTRING(CAST(end_date AS CHAR), 9, 2) = '00'
                    OR CAST(SUBSTRING(CAST(end_date AS CHAR), 6, 2) AS UNSIGNED) > 12
                    OR CAST(SUBSTRING(CAST(end_date AS CHAR), 9, 2) AS UNSIGNED) > 31
                )
            ");

            /**
             * Now enforce nullable columns (your intended v2 behavior)
             */
            DB::statement("
                ALTER TABLE utxvj_pm_user_data_projects
                    MODIFY title TEXT NULL,
                    MODIFY start_date DATE NULL,
                    MODIFY end_date DATE NULL,
                    MODIFY funding_agency_id INT NULL,
                    MODIFY other_funding_agency VARCHAR(255) NULL,
                    MODIFY proponent_role_id INT NULL,
                    MODIFY project_status INT NULL,
                    MODIFY reference VARCHAR(255) NULL
            ");

            /**
             * Convert sentinel to NULL (only if we had to use sentinel due to NOT NULL)
             */
            if (!$startIsNullable) {
                DB::statement("
                    UPDATE utxvj_pm_user_data_projects
                    SET start_date = NULL
                    WHERE start_date = '{$sentinel}'
                ");
            }

            if (!$endIsNullable) {
                DB::statement("
                    UPDATE utxvj_pm_user_data_projects
                    SET end_date = NULL
                    WHERE end_date = '{$sentinel}'
                ");
            }
        }

        /**
         * #1 + #2 - utxvj_pm_user_data changes
         */
        if (Schema::hasTable('utxvj_pm_user_data')) {
            Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
                if (Schema::hasColumn('utxvj_pm_user_data', 'middle_name')) {
                    $table->string('middle_name', 100)->nullable()->change();
                }
                if (Schema::hasColumn('utxvj_pm_user_data', 'suffix_name')) {
                    $table->string('suffix_name', 50)->nullable()->change();
                }
                if (Schema::hasColumn('utxvj_pm_user_data', 'institution_other')) {
                    $table->string('institution_other', 255)->nullable()->change();
                }
                if (Schema::hasColumn('utxvj_pm_user_data', 'title_id')) {
                    $table->unsignedBigInteger('title_id')->nullable(false)->change();
                }
            });
        }

        /**
         * #2 - utxvj_pm_user_data_educations: awards -> NULL
         */
        if (Schema::hasTable('utxvj_pm_user_data_educations') && Schema::hasColumn('utxvj_pm_user_data_educations', 'awards')) {
            Schema::table('utxvj_pm_user_data_educations', function (Blueprint $table) {
                $table->string('awards', 255)->nullable()->change();
            });
        }

        /**
         * #3 - utxvj_pm_submission_implementation_sites nullable + cleanup + timestamps nullable
         */
        if (Schema::hasTable('utxvj_pm_submission_implementation_sites')) {
            DB::statement("
                ALTER TABLE utxvj_pm_submission_implementation_sites
                    MODIFY concept_id INT NULL,
                    MODIFY submission_id INT NULL,
                    MODIFY site VARCHAR(255) NULL,
                    MODIFY region_id INT NULL,
                    MODIFY municipality_id INT NULL,
                    MODIFY province_id INT NULL,
                    MODIFY barangay_id INT NULL,
                    MODIFY foreign_barangay VARCHAR(255) NULL,
                    MODIFY foreign_municipality VARCHAR(255) NULL,
                    MODIFY foreign_district VARCHAR(255) NULL,
                    MODIFY foreign_province VARCHAR(255) NULL,
                    MODIFY foreign_region VARCHAR(255) NULL
            ");

            DB::statement("
                UPDATE utxvj_pm_submission_implementation_sites
                SET
                  site = NULLIF(site, ''),
                  foreign_barangay = NULLIF(foreign_barangay, ''),
                  foreign_municipality = NULLIF(foreign_municipality, ''),
                  foreign_district = NULLIF(foreign_district, ''),
                  foreign_province = NULLIF(foreign_province, ''),
                  foreign_region = NULLIF(foreign_region, '')
            ");

            DB::statement("
                ALTER TABLE utxvj_pm_submission_implementation_sites
                    MODIFY created_at TIMESTAMP NULL,
                    MODIFY updated_at TIMESTAMP NULL
            ");
        }

        /**
         * #4 - utxvj_pm_submission_statuses add timestamps if missing
         */
        if (Schema::hasTable('utxvj_pm_submission_statuses')) {
            Schema::table('utxvj_pm_submission_statuses', function (Blueprint $table) {
                if (!Schema::hasColumn('utxvj_pm_submission_statuses', 'created_at')) {
                    $table->timestamp('created_at')->nullable()->after('is_council_notified');
                }
                if (!Schema::hasColumn('utxvj_pm_submission_statuses', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });
        }

        /**
         * #5 - utxvj_pm_submission_messages: concept_id + timestamps + submission_id bigint nullable
         */
        if (Schema::hasTable('utxvj_pm_submission_messages')) {
            Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
                if (!Schema::hasColumn('utxvj_pm_submission_messages', 'concept_id')) {
                    $table->unsignedBigInteger('concept_id')->nullable()->after('submission_id');
                }
                if (!Schema::hasColumn('utxvj_pm_submission_messages', 'created_at')) {
                    $table->timestamp('created_at')->nullable()->after('status');
                }
                if (!Schema::hasColumn('utxvj_pm_submission_messages', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });

            Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
                if (Schema::hasColumn('utxvj_pm_submission_messages', 'submission_id')) {
                    $table->unsignedBigInteger('submission_id')->nullable()->change();
                }
            });
        }

        /**
         * #6 - utxvj_pm_submission_csf: concept_id + timestamps
         */
        if (Schema::hasTable('utxvj_pm_submission_csf')) {
            Schema::table('utxvj_pm_submission_csf', function (Blueprint $table) {
                if (!Schema::hasColumn('utxvj_pm_submission_csf', 'concept_id')) {
                    $table->unsignedBigInteger('concept_id')->nullable()->after('csfqset_id');
                }
                if (!Schema::hasColumn('utxvj_pm_submission_csf', 'created_at')) {
                    $table->timestamp('created_at')->nullable()->after('date_submitted');
                }
                if (!Schema::hasColumn('utxvj_pm_submission_csf', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });
        }

        /**
         * #7 + #8 - utxvj_pm_call_proposals: fix invalid evaluation_start_date, remarks nullable, add is_fullblown
         */
        if (Schema::hasTable('utxvj_pm_call_proposals')) {
            DB::statement("
              UPDATE utxvj_pm_call_proposals
              SET evaluation_start_date = COALESCE(
                CASE
                  WHEN start_date IS NULL OR CAST(start_date AS CHAR) LIKE '0000-00-00%' THEN NULL
                  ELSE DATE(start_date)
                END,
                CASE
                  WHEN end_date IS NULL OR CAST(end_date AS CHAR) LIKE '0000-00-00%' THEN NULL
                  ELSE DATE(end_date)
                END,
                CURDATE()
              )
              WHERE CAST(evaluation_start_date AS CHAR) = '0000-00-00'
            ");

            if (Schema::hasColumn('utxvj_pm_call_proposals', 'remarks')) {
                Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
                    $table->string('remarks', 255)->nullable()->change();
                });
            }

            if (!Schema::hasColumn('utxvj_pm_call_proposals', 'is_fullblown')) {
                Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
                    $table->tinyInteger('is_fullblown')
                        ->default(0)
                        ->comment('0=Concept, 1=Fullblown')
                        ->after('accepted_proposal_type');
                });
            }
        }
    }

    public function down(): void
    {
        // Best-effort rollback

        if (Schema::hasTable('utxvj_pm_call_proposals') && Schema::hasColumn('utxvj_pm_call_proposals', 'is_fullblown')) {
            Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
                $table->dropColumn('is_fullblown');
            });
        }

        if (Schema::hasTable('utxvj_pm_call_proposals') && Schema::hasColumn('utxvj_pm_call_proposals', 'remarks')) {
            Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
                $table->string('remarks', 255)->nullable(false)->change();
            });
        }

        if (Schema::hasTable('utxvj_pm_submission_csf')) {
            Schema::table('utxvj_pm_submission_csf', function (Blueprint $table) {
                if (Schema::hasColumn('utxvj_pm_submission_csf', 'updated_at')) $table->dropColumn('updated_at');
                if (Schema::hasColumn('utxvj_pm_submission_csf', 'created_at')) $table->dropColumn('created_at');
                if (Schema::hasColumn('utxvj_pm_submission_csf', 'concept_id')) $table->dropColumn('concept_id');
            });
        }

        if (Schema::hasTable('utxvj_pm_submission_messages')) {
            Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
                if (Schema::hasColumn('utxvj_pm_submission_messages', 'submission_id')) {
                    $table->unsignedInteger('submission_id')->nullable(false)->change();
                }
            });

            Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) {
                if (Schema::hasColumn('utxvj_pm_submission_messages', 'updated_at')) $table->dropColumn('updated_at');
                if (Schema::hasColumn('utxvj_pm_submission_messages', 'created_at')) $table->dropColumn('created_at');
                if (Schema::hasColumn('utxvj_pm_submission_messages', 'concept_id')) $table->dropColumn('concept_id');
            });
        }

        if (Schema::hasTable('utxvj_pm_submission_statuses')) {
            Schema::table('utxvj_pm_submission_statuses', function (Blueprint $table) {
                if (Schema::hasColumn('utxvj_pm_submission_statuses', 'updated_at')) $table->dropColumn('updated_at');
                if (Schema::hasColumn('utxvj_pm_submission_statuses', 'created_at')) $table->dropColumn('created_at');
            });
        }

        if (Schema::hasTable('utxvj_pm_submission_implementation_sites')) {
            DB::statement("
                ALTER TABLE utxvj_pm_submission_implementation_sites
                    MODIFY concept_id INT NULL,
                    MODIFY submission_id INT UNSIGNED NULL,
                    MODIFY site VARCHAR(255) NOT NULL,
                    MODIFY region_id INT NULL,
                    MODIFY municipality_id INT NOT NULL,
                    MODIFY province_id INT NULL,
                    MODIFY barangay_id INT NOT NULL,
                    MODIFY foreign_barangay VARCHAR(255) NOT NULL,
                    MODIFY foreign_municipality VARCHAR(255) NOT NULL,
                    MODIFY foreign_district VARCHAR(255) NOT NULL,
                    MODIFY foreign_province VARCHAR(255) NOT NULL,
                    MODIFY foreign_region VARCHAR(255) NOT NULL
            ");
        }

        if (Schema::hasTable('utxvj_pm_user_data') && Schema::hasColumn('utxvj_pm_user_data', 'institution_other')) {
            Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
                $table->string('institution_other', 255)->nullable(false)->default('')->change();
            });
        }

        if (Schema::hasTable('utxvj_pm_user_data_educations') && Schema::hasColumn('utxvj_pm_user_data_educations', 'awards')) {
            Schema::table('utxvj_pm_user_data_educations', function (Blueprint $table) {
                $table->string('awards', 255)->nullable(false)->default('')->change();
            });
        }

        if (Schema::hasTable('utxvj_pm_user_data')) {
            Schema::table('utxvj_pm_user_data', function (Blueprint $table) {
                if (Schema::hasColumn('utxvj_pm_user_data', 'middle_name')) {
                    $table->string('middle_name', 100)->default('')->nullable(false)->change();
                }
                if (Schema::hasColumn('utxvj_pm_user_data', 'suffix_name')) {
                    $table->string('suffix_name', 50)->default('')->nullable(false)->change();
                }
                if (Schema::hasColumn('utxvj_pm_user_data', 'title_id')) {
                    $table->unsignedInteger('title_id')->nullable(false)->change();
                }
            });
        }

        // NOTE: We keep utxvj_pm_user_data_projects rollback minimal to avoid failing when NULLs exist.
    }
};
