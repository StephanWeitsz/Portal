<x-layouts::home.header :title="$title ?? null">
    <div class="pt-24 bg-gray-100 [overflow-wrap:anywhere]">
        <div class="min-h-screen flex flex-col items-center">
            <div class="w-full md:max-w-5xl p-4 sm:p-6 bg-white shadow-md sm:rounded-lg prose">
                <div class="max-w-6xl mx-auto px-0 sm:px-6 py-8 sm:py-16 text-gray-800">

                    <!-- Hero Section -->
                    <section class="text-center mb-12 sm:mb-20">
                        <h1 class="text-3xl sm:text-5xl font-bold mb-6">
                            Contact Us
                        </h1>

                        <p class="max-w-3xl mx-auto text-lg text-gray-600 leading-8">
                            If you have any questions, concerns, maintenance matters,
                            or general enquiries regarding the community or Riebeeck Village HOA portal,
                            please contact us using the form below.
                        </p>
                    </section>

                    <!-- Contact Section -->
                    <section class="grid lg:grid-cols-2 gap-12 items-start">

                        <!-- Contact Information -->
                        <div class="bg-gray-100 rounded-3xl p-5 sm:p-10">

                            <h2 class="text-3xl font-bold mb-6">
                                Get In Touch
                            </h2>

                            <div class="space-y-6 text-gray-700">

                                <div>
                                    <h3 class="font-semibold text-lg mb-1">
                                        Email Address
                                    </h3>

                                    <p>
                                        riebeeckvhoa@gmail.com
                                    </p>
                                </div>

                                <div>
                                    <h3 class="font-semibold text-lg mb-1">
                                        Community Support
                                    </h3>

                                    <p>
                                        For enquiries, resident support,
                                        maintenance concerns, and general communication.
                                    </p>
                                </div>

                                <div>
                                    <h3 class="font-semibold text-lg mb-1">
                                        Office Address
                                    </h3>

                                    <p>
                                        14 Platberg St<br>
                                        van Riebeeck Park<br>
                                        Kempton Park<br>
                                        1619
                                    </p>
                                </div>

                                <div>
                                    <h3 class="font-semibold text-lg mb-1">
                                        Office Hours
                                    </h3>

                                    <p>
                                        Monday - Friday<br>
                                        08:00 - 17:00
                                    </p>
                                </div>

                                <div>
                                    <h3 class="font-semibold text-lg mb-1">
                                        Security Companies
                                    </h3>

                                    <p>
                                        1. MML : 011 972 9115<br>
                                        2. Mamba : 011 609 0237<br>
                                        3. Supercops : 011 425 3069<br>
                                        4. Alpha : 011 394 1880
                                    </p>
                                </div>

                            </div>

                        </div>

                        <!-- Contact Form -->
                        <div class="bg-white border rounded-3xl p-5 sm:p-10 shadow-sm">

                            <form id="contact-form" method="POST" action="{{ route('contact.send') }}" class="scroll-mt-32 space-y-6">
                                @csrf

                                <!-- Name -->
                                <div>
                                    <label for="contact-name" class="block text-sm font-medium mb-2">
                                        Full Name
                                    </label>

                                    <input type="text"
                                        id="contact-name" name="name"
                                        required
                                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>

                                <!-- Email -->
                                <div>
                                    <label for="contact-email" class="block text-sm font-medium mb-2">
                                        Email Address
                                    </label>

                                    <input type="email"
                                        id="contact-email" name="email"
                                        required
                                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>

                                <!-- Subject -->
                                <div>
                                    <label for="contact-subject" class="block text-sm font-medium mb-2">
                                        Subject
                                    </label>

                                    <input type="text"
                                        id="contact-subject" name="subject"
                                        required
                                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>

                                <!-- Message -->
                                <div>
                                    <label for="contact-message" class="block text-sm font-medium mb-2">
                                        Message
                                    </label>

                                    <textarea id="contact-message" name="message"
                                            rows="8"
                                            required
                                            class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                                </div>

                                <!-- Submit -->
                                <div>
                                    <button type="submit"
                                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-4 rounded-xl transition">
                                        Send Message
                                    </button>
                                </div>

                            </form>

                        </div>
                        
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-layouts::home.header>
