<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function colExists(string $table, string $column): bool
    {
        return Schema::hasColumn($table, $column);
    }

    public function up(): void
    {
        /**
         * #2 - utxvj_pm_user_data_projects:
         * Fix invalid/zero dates WITHOUT violating NOT NULL constraint
         */
        if (Schema::hasTable('utxvj_pm_user_data_projects')) {
            $dbName = DB::connection()->getDatabaseName();
            $sentinel = '1000-01-01';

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

            // Make columns nullable (matches your localhost working schema intent)
            DB::statement("
                ALTER TABLE utxvj_pm_user_data_projects
                    MODIFY title TEXT NULL,
                    MODIFY start_date DATE NULL,
                    MODIFY end_date DATE NULL,
                    MODIFY funding_agency_id INT NULL,
                    MODIFY other_funding_agency VARCHAR(255) NULL,
                    MODIFY proponent_role_id INT NULL,
                    MODIFY project_status VARCHAR(255) NULL,
                    MODIFY reference VARCHAR(255) NULL
            ");

            // Convert sentinel to NULL (only if we had to use sentinel)
            if (!$startIsNullable) {
                DB::statement("UPDATE utxvj_pm_user_data_projects SET start_date = NULL WHERE start_date = '{$sentinel}'");
            }
            if (!$endIsNullable) {
                DB::statement("UPDATE utxvj_pm_user_data_projects SET end_date = NULL WHERE end_date = '{$sentinel}'");
            }
        }

        /**
         * #1 + #2 - utxvj_pm_user_data (no doctrine/dbal needed)
         */
        if (Schema::hasTable('utxvj_pm_user_data')) {
            if ($this->colExists('utxvj_pm_user_data', 'middle_name')) {
                DB::statement("ALTER TABLE utxvj_pm_user_data MODIFY middle_name VARCHAR(100) NULL");
            }
            if ($this->colExists('utxvj_pm_user_data', 'suffix_name')) {
                DB::statement("ALTER TABLE utxvj_pm_user_data MODIFY suffix_name VARCHAR(50) NULL");
            }
            if ($this->colExists('utxvj_pm_user_data', 'institution_other')) {
                DB::statement("ALTER TABLE utxvj_pm_user_data MODIFY institution_other VARCHAR(255) NULL");
            }
            if ($this->colExists('utxvj_pm_user_data', 'title_id')) {
                DB::statement("ALTER TABLE utxvj_pm_user_data MODIFY title_id BIGINT UNSIGNED NOT NULL");
            }
        }

        /**
         * #2 - utxvj_pm_user_data_educations: awards -> NULL
         */
        if (Schema::hasTable('utxvj_pm_user_data_educations') && $this->colExists('utxvj_pm_user_data_educations', 'awards')) {
            DB::statement("ALTER TABLE utxvj_pm_user_data_educations MODIFY awards VARCHAR(255) NULL");
        }

        /**
         * #3 - utxvj_pm_submission_implementation_sites
         * Server v2 is missing columns vs localhost, so:
         *   1) ADD missing columns first
         *   2) MODIFY only existing columns (one-by-one)
         *   3) cleanup empty strings -> NULL after nullable change
         */
        $sitesTable = 'utxvj_pm_submission_implementation_sites';
        if (Schema::hasTable($sitesTable)) {

            // --- ADD missing columns safely ---
            $hasConceptId     = Schema::hasColumn($sitesTable, 'concept_id');
            $hasRegionId      = Schema::hasColumn($sitesTable, 'region_id');
            $hasProvinceId    = Schema::hasColumn($sitesTable, 'province_id');
            $hasCreatedAt     = Schema::hasColumn($sitesTable, 'created_at');
            $hasUpdatedAt     = Schema::hasColumn($sitesTable, 'updated_at');
            $hasSiteId        = Schema::hasColumn($sitesTable, 'site_id');
            $hasCountryId     = Schema::hasColumn($sitesTable, 'country_id');
            $hasMunicipality  = Schema::hasColumn($sitesTable, 'municipality_id');
            $hasForeignRegion = Schema::hasColumn($sitesTable, 'foreign_region');

            Schema::table($sitesTable, function (Blueprint $table) use (
                $hasConceptId, $hasRegionId, $hasProvinceId, $hasCreatedAt, $hasUpdatedAt,
                $hasSiteId, $hasCountryId, $hasMunicipality, $hasForeignRegion
            ) {
                if (!$hasConceptId) {
                    // match localhost order: after site_id
                    $hasSiteId ? $table->integer('concept_id')->nullable()->after('site_id')
                               : $table->integer('concept_id')->nullable();
                }

                if (!$hasRegionId) {
                    // match localhost: after country_id
                    $hasCountryId ? $table->integer('region_id')->nullable()->after('country_id')
                                  : $table->integer('region_id')->nullable();
                }

                if (!$hasProvinceId) {
                    // match localhost: after municipality_id
                    $hasMunicipality ? $table->integer('province_id')->nullable()->after('municipality_id')
                                     : $table->integer('province_id')->nullable();
                }

                if (!$hasCreatedAt) {
                    // match localhost: after foreign_region
                    $hasForeignRegion ? $table->timestamp('created_at')->nullable()->after('foreign_region')
                                      : $table->timestamp('created_at')->nullable();
                }

                if (!$hasUpdatedAt) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });

            // --- MODIFY columns to nullable (except site_id + country_id) ---
            $modify = function (string $sql) {
                DB::statement($sql);
            };

            if (Schema::hasColumn($sitesTable, 'concept_id'))        $modify("ALTER TABLE {$sitesTable} MODIFY concept_id INT NULL");
            if (Schema::hasColumn($sitesTable, 'submission_id'))     $modify("ALTER TABLE {$sitesTable} MODIFY submission_id INT NULL");
            if (Schema::hasColumn($sitesTable, 'site'))             $modify("ALTER TABLE {$sitesTable} MODIFY site VARCHAR(255) NULL");
            if (Schema::hasColumn($sitesTable, 'region_id'))        $modify("ALTER TABLE {$sitesTable} MODIFY region_id INT NULL");
            if (Schema::hasColumn($sitesTable, 'municipality_id'))  $modify("ALTER TABLE {$sitesTable} MODIFY municipality_id INT NULL");
            if (Schema::hasColumn($sitesTable, 'province_id'))      $modify("ALTER TABLE {$sitesTable} MODIFY province_id INT NULL");
            if (Schema::hasColumn($sitesTable, 'barangay_id'))      $modify("ALTER TABLE {$sitesTable} MODIFY barangay_id INT NULL");

            if (Schema::hasColumn($sitesTable, 'foreign_barangay'))     $modify("ALTER TABLE {$sitesTable} MODIFY foreign_barangay VARCHAR(255) NULL");
            if (Schema::hasColumn($sitesTable, 'foreign_municipality')) $modify("ALTER TABLE {$sitesTable} MODIFY foreign_municipality VARCHAR(255) NULL");
            if (Schema::hasColumn($sitesTable, 'foreign_district'))     $modify("ALTER TABLE {$sitesTable} MODIFY foreign_district VARCHAR(255) NULL");
            if (Schema::hasColumn($sitesTable, 'foreign_province'))     $modify("ALTER TABLE {$sitesTable} MODIFY foreign_province VARCHAR(255) NULL");
            if (Schema::hasColumn($sitesTable, 'foreign_region'))       $modify("ALTER TABLE {$sitesTable} MODIFY foreign_region VARCHAR(255) NULL");

            if (Schema::hasColumn($sitesTable, 'created_at')) $modify("ALTER TABLE {$sitesTable} MODIFY created_at TIMESTAMP NULL");
            if (Schema::hasColumn($sitesTable, 'updated_at')) $modify("ALTER TABLE {$sitesTable} MODIFY updated_at TIMESTAMP NULL");

            // --- cleanup empty strings -> NULL (now safe because cols are nullable) ---
            DB::statement("
                UPDATE {$sitesTable}
                SET
                  site = NULLIF(site, ''),
                  foreign_barangay = NULLIF(foreign_barangay, ''),
                  foreign_municipality = NULLIF(foreign_municipality, ''),
                  foreign_district = NULLIF(foreign_district, ''),
                  foreign_province = NULLIF(foreign_province, ''),
                  foreign_region = NULLIF(foreign_region, '')
            ");
        }

        /**
         * #4 - utxvj_pm_submission_statuses timestamps + concept_id
         * FIX: add concept_id column (nullable) to match localhost and stop insert error
         */
        if (Schema::hasTable('utxvj_pm_submission_statuses')) {
            $hasConceptId = Schema::hasColumn('utxvj_pm_submission_statuses', 'concept_id');
            $hasSubmissionId = Schema::hasColumn('utxvj_pm_submission_statuses', 'submission_id');

            // ✅ Add concept_id if missing
            Schema::table('utxvj_pm_submission_statuses', function (Blueprint $table) use ($hasConceptId, $hasSubmissionId) {
                if (!$hasConceptId) {
                    $hasSubmissionId
                        ? $table->integer('concept_id')->nullable()->after('submission_id')
                        : $table->integer('concept_id')->nullable();
                }
            });

            // ✅ Existing timestamps logic
            $hasCreatedAt = Schema::hasColumn('utxvj_pm_submission_statuses', 'created_at');
            $hasUpdatedAt = Schema::hasColumn('utxvj_pm_submission_statuses', 'updated_at');
            $hasAfterCol  = Schema::hasColumn('utxvj_pm_submission_statuses', 'is_council_notified');

            Schema::table('utxvj_pm_submission_statuses', function (Blueprint $table) use ($hasCreatedAt, $hasUpdatedAt, $hasAfterCol) {
                if (!$hasCreatedAt) {
                    $hasAfterCol ? $table->timestamp('created_at')->nullable()->after('is_council_notified')
                                 : $table->timestamp('created_at')->nullable();
                }
                if (!$hasUpdatedAt) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });
        }

        /**
         * #5 - utxvj_pm_submission_messages: concept_id + timestamps + submission_id bigint nullable
         */
        if (Schema::hasTable('utxvj_pm_submission_messages')) {
            $hasConceptId = Schema::hasColumn('utxvj_pm_submission_messages', 'concept_id');
            $hasCreatedAt = Schema::hasColumn('utxvj_pm_submission_messages', 'created_at');
            $hasUpdatedAt = Schema::hasColumn('utxvj_pm_submission_messages', 'updated_at');
            $hasSubmissionId = Schema::hasColumn('utxvj_pm_submission_messages', 'submission_id');

            Schema::table('utxvj_pm_submission_messages', function (Blueprint $table) use ($hasConceptId, $hasCreatedAt, $hasUpdatedAt, $hasSubmissionId) {
                if (!$hasConceptId && $hasSubmissionId) {
                    $table->unsignedBigInteger('concept_id')->nullable()->after('submission_id');
                } elseif (!$hasConceptId) {
                    $table->unsignedBigInteger('concept_id')->nullable();
                }

                if (!$hasCreatedAt) {
                    $table->timestamp('created_at')->nullable();
                }
                if (!$hasUpdatedAt) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });

            if ($hasSubmissionId) {
                DB::statement("ALTER TABLE utxvj_pm_submission_messages MODIFY submission_id BIGINT UNSIGNED NULL");
            }
        }

        /**
         * #6 - utxvj_pm_submission_csf: concept_id + timestamps
         */
        if (Schema::hasTable('utxvj_pm_submission_csf')) {
            $hasConceptId = Schema::hasColumn('utxvj_pm_submission_csf', 'concept_id');
            $hasCreatedAt = Schema::hasColumn('utxvj_pm_submission_csf', 'created_at');
            $hasUpdatedAt = Schema::hasColumn('utxvj_pm_submission_csf', 'updated_at');
            $hasAfterCol  = Schema::hasColumn('utxvj_pm_submission_csf', 'csfqset_id');

            Schema::table('utxvj_pm_submission_csf', function (Blueprint $table) use ($hasConceptId, $hasCreatedAt, $hasUpdatedAt, $hasAfterCol) {
                if (!$hasConceptId) {
                    $hasAfterCol ? $table->unsignedBigInteger('concept_id')->nullable()->after('csfqset_id')
                                 : $table->unsignedBigInteger('concept_id')->nullable();
                }
                if (!$hasCreatedAt) {
                    $table->timestamp('created_at')->nullable();
                }
                if (!$hasUpdatedAt) {
                    $table->timestamp('updated_at')->nullable()->after('created_at');
                }
            });
        }

        /**
         * #7 + #8 - utxvj_pm_call_proposals: fix invalid evaluation_start_date, remarks nullable, add is_fullblown
         */
        if (Schema::hasTable('utxvj_pm_call_proposals')) {
            $hasEval  = Schema::hasColumn('utxvj_pm_call_proposals', 'evaluation_start_date');
            $hasStart = Schema::hasColumn('utxvj_pm_call_proposals', 'start_date');
            $hasEnd   = Schema::hasColumn('utxvj_pm_call_proposals', 'end_date');

            if ($hasEval && $hasStart && $hasEnd) {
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
            }

            if (Schema::hasColumn('utxvj_pm_call_proposals', 'remarks')) {
                DB::statement("ALTER TABLE utxvj_pm_call_proposals MODIFY remarks VARCHAR(255) NULL");
            }

            if (!Schema::hasColumn('utxvj_pm_call_proposals', 'is_fullblown')) {
                $hasAfter = Schema::hasColumn('utxvj_pm_call_proposals', 'accepted_proposal_type');

                Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) use ($hasAfter) {
                    $col = $table->tinyInteger('is_fullblown')
                        ->default(0)
                        ->comment('0=Concept, 1=Fullblown');

                    if ($hasAfter) {
                        $col->after('accepted_proposal_type');
                    }
                });
            }
        }

        /**
         * #9 - utxvj_pm_api: add endpoint_concept + default value
         * endpoint_concept = /v1/concept
         */
        if (Schema::hasTable('utxvj_pm_api')) {

            // add column if missing
            if (!Schema::hasColumn('utxvj_pm_api', 'endpoint_concept')) {
                $hasUri = Schema::hasColumn('utxvj_pm_api', 'uri');

                Schema::table('utxvj_pm_api', function (Blueprint $table) use ($hasUri) {
                    $col = $table->string('endpoint_concept', 255)->nullable();

                    // place after uri if it exists
                    if ($hasUri) {
                        $col->after('uri');
                    }
                });
            }

            // populate existing rows (only if empty/null)
            DB::table('utxvj_pm_api')
                ->whereNull('endpoint_concept')
                ->orWhere('endpoint_concept', '')
                ->update(['endpoint_concept' => '/v1/concept']);
        }

              if (!Schema::hasTable('utxvj_pm_submission_lib_equipments')) {
            Schema::create('utxvj_submission_lib_equipments', function (Blueprint $table) {
                $table->bigIncrements('subequip_id');
                $table->unsignedBigInteger('submission_id');
                $table->unsignedBigInteger('lib_id');
                $table->unsignedBigInteger('lib_item_id');
                $table->unsignedBigInteger('implementing_agency');
                $table->unsignedBigInteger('location_equipment');
                $table->decimal('aep_quantity', 12, 2)->nullable();
                $table->text('aep_description')->nullable();
                $table->decimal('aa_unitcost', 18, 2)->nullable();
                $table->decimal('aa_totalcost', 18, 2)->nullable();
                $table->string('serial_number')->nullable();
                $table->date('date_acquired')->nullable();
                $table->string('inv_controlno')->nullable();
                $table->string('item_condition')->nullable();
                $table->unsignedInteger('equipment_status')->default(1);
                $table->text('equipment_remarks')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->dateTime('datemodified')->nullable();
            });
        }

        if (!Schema::hasTable('utxvj_pm_submission_equipment_supplementaries')) {
            Schema::create('utxvj_submission_equipment_supplementaries', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('submission_id');
                $table->unsignedBigInteger('supplementary_id');
                $table->unsignedBigInteger('lib_id');
                $table->unsignedBigInteger('implementing_agency');
                $table->string('filename');
                $table->unsignedBigInteger('size')->nullable();
                $table->string('filetype', 20)->nullable();
                $table->unsignedInteger('status_id')->default(1);
                $table->text('remarks')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->dateTime('date_uploaded')->nullable();
                $table->dateTime('datemodified')->nullable();
            });
        }

        if (!Schema::hasTable('utxvj_pm_equipment_revision_logs')) {
            Schema::create('utxvj_equipment_revision_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('submission_id');
                $table->unsignedBigInteger('lib_id');
                $table->unsignedBigInteger('implementing_agency');
                $table->unsignedInteger('action');
                $table->string('description')->nullable();
                $table->unsignedBigInteger('user_id');
                $table->longText('jsondata');
                $table->dateTime('date_created');
            });
        }

        $ebTable = 'utxvj_pm_submissions_estimatedbudgetary';
        if (Schema::hasTable($ebTable)) {
            if (!Schema::hasColumn($ebTable, 'year_no')) {
                $hasConceptLib = Schema::hasColumn($ebTable, 'concept_lib');

                Schema::table($ebTable, function (Blueprint $table) use ($hasConceptLib) {
                    $col = $table->unsignedInteger('year_no')->nullable();

                    // place after concept_lib if it exists
                    if ($hasConceptLib) {
                        $col->after('concept_lib');
                    }
                });
            }
        }

    }

    public function down(): void
    {
        // Best-effort rollback only (avoid breaking if NULLs exist)

        if (Schema::hasTable('utxvj_pm_call_proposals') && Schema::hasColumn('utxvj_pm_call_proposals', 'is_fullblown')) {
            Schema::table('utxvj_pm_call_proposals', function (Blueprint $table) {
                $table->dropColumn('is_fullblown');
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
                if (Schema::hasColumn('utxvj_pm_submission_messages', 'updated_at')) $table->dropColumn('updated_at');
                if (Schema::hasColumn('utxvj_pm_submission_messages', 'created_at')) $table->dropColumn('created_at');
                if (Schema::hasColumn('utxvj_pm_submission_messages', 'concept_id')) $table->dropColumn('concept_id');
            });
        }

        if (Schema::hasTable('utxvj_pm_submission_statuses')) {

            // ✅ CLEAN ZERO DATETIME VALUES FIRST (STRICT MODE SAFE)
            DB::statement("UPDATE utxvj_pm_submission_statuses SET date_modified = NULL WHERE CAST(date_modified AS CHAR) LIKE '0000-00-00%'");
            DB::statement("UPDATE utxvj_pm_submission_statuses SET date_actual = NULL WHERE CAST(date_actual AS CHAR) LIKE '0000-00-00%'");
            DB::statement("UPDATE utxvj_pm_submission_statuses SET date_created = NULL WHERE CAST(date_created AS CHAR) LIKE '0000-00-00%'");
            DB::statement("UPDATE utxvj_pm_submission_statuses SET created_at = NULL WHERE CAST(created_at AS CHAR) LIKE '0000-00-00%'");
            DB::statement("UPDATE utxvj_pm_submission_statuses SET updated_at = NULL WHERE CAST(updated_at AS CHAR) LIKE '0000-00-00%'");

            // ✅ now safe to change submission_id to nullable if you need it
            DB::statement("ALTER TABLE utxvj_pm_submission_statuses MODIFY submission_id INT UNSIGNED NULL");

        }

        if (Schema::hasTable('utxvj_pm_api') && Schema::hasColumn('utxvj_pm_api', 'endpoint_concept')) {
            Schema::table('utxvj_pm_api', function (Blueprint $table) {
                $table->dropColumn('endpoint_concept');
            });
        }

        if (Schema::hasTable('utxvj_pm_submissions_estimatedbudgetary')
            && Schema::hasColumn('utxvj_pm_submissions_estimatedbudgetary', 'year_no')) {
            Schema::table('utxvj_pm_submissions_estimatedbudgetary', function (Blueprint $table) {
                $table->dropColumn('year_no');
            });
        }

        Schema::dropIfExists('utxvj_pm_equipment_revision_logs');
        Schema::dropIfExists('utxvj_pm_submission_equipment_supplementaries');
        Schema::dropIfExists('utxvj_pm_submission_lib_equipments');

    }
};
