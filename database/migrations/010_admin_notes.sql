-- =====================================================================
-- Migration: Phase 6B (Final Assessment, Certificate, Notifications, Admin)
-- The certificates, notifications, and final_assessment tables already
-- existed in the original schema.sql — only final_assessment_bank is new
-- (see 009_final_assessment_bank.sql). This file just documents how to
-- create your first admin account, since there is no admin signup form.
-- =====================================================================

USE speakwise;

-- Replace the email below with the account you want to promote to admin:
-- UPDATE users SET role = 'admin' WHERE email = 'you@example.com';
