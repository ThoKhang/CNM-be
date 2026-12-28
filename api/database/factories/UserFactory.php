<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Thời điểm xác thực của tài khoản thử không được sớm hơn lúc tạo.
        $createdAt = now();

        return [
            'ho_ten' => fake()->name(),
            'ten_dang_nhap' => 'test_'.fake()->unique()->uuid(),
            'email' => fake()->unique()->safeEmail(),
            'ngay_tao' => $createdAt,
            'thoi_gian_xac_thuc_email' => $createdAt,
            'mat_khau' => static::$password ??= Hash::make('password'),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'thoi_gian_xac_thuc_email' => null,
        ]);
    }
}
