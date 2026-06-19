-- Update wardrobe_categories to match UI expectations
DELETE FROM wardrobe_categories;

INSERT INTO wardrobe_categories (category_id, category_name) VALUES
(1, 'Casual'),
(2, 'Formal'),
(3, 'Office Wear'),
(4, 'College Wear'),
(5, 'Uniforms'),
(6, 'Traditional'),
(7, 'Western');
