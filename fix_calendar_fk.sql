-- Fix foreign key constraint for calendar_events
-- Drop the incorrect constraint
ALTER TABLE calendar_events DROP FOREIGN KEY fk_wardrobe;

-- Add correct constraint pointing to user_wardrobe
ALTER TABLE calendar_events 
ADD CONSTRAINT fk_wardrobe FOREIGN KEY (wardrobe_id) REFERENCES user_wardrobe(wardrobe_id) ON DELETE CASCADE;
