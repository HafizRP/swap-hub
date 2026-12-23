<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes for the most frequent listing, feed, chat, and admin dashboard queries.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('created_at', 'users_created_at_index');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'projects_status_created_at_index');
            $table->index(['owner_id', 'status'], 'projects_owner_id_status_index');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->index('updated_at', 'conversations_updated_at_index');
        });

        Schema::table('conversation_user', function (Blueprint $table) {
            $table->index(['user_id', 'conversation_id'], 'conversation_user_user_id_conversation_id_index');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->index(['conversation_id', 'user_id', 'created_at'], 'messages_conversation_user_created_index');
        });

        Schema::table('github_activities', function (Blueprint $table) {
            $table->index(['project_id', 'activity_at'], 'github_activities_project_id_activity_at_index');
        });

        Schema::table('project_milestones', function (Blueprint $table) {
            $table->index(['project_id', 'due_date'], 'project_milestones_project_id_due_date_index');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->index(['assigned_to', 'status'], 'tasks_assigned_to_status_index');
        });

        Schema::table('skill_swap_requests', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'skill_swap_requests_status_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_created_at_index');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex('projects_status_created_at_index');
            $table->dropIndex('projects_owner_id_status_index');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('conversations_updated_at_index');
        });

        Schema::table('conversation_user', function (Blueprint $table) {
            $table->dropIndex('conversation_user_user_id_conversation_id_index');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_conversation_user_created_index');
        });

        Schema::table('github_activities', function (Blueprint $table) {
            $table->dropIndex('github_activities_project_id_activity_at_index');
        });

        Schema::table('project_milestones', function (Blueprint $table) {
            $table->dropIndex('project_milestones_project_id_due_date_index');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex('tasks_assigned_to_status_index');
        });

        Schema::table('skill_swap_requests', function (Blueprint $table) {
            $table->dropIndex('skill_swap_requests_status_created_at_index');
        });
    }
};
