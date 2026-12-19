<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $this->call(UserSeeder::class);
        // $this->call(CourseSeeder::class);
        // $this->call(ChapterLessonSeeder::class);

        // $this->call(QuranSeeder::class);
        // $this->call(QuranVerseSeeder::class);
    }
}
