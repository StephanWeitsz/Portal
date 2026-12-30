<x-layouts::home.header :title="$title ?? null">
    <div class="pt-24 bg-gray-100 [overflow-wrap:anywhere]">
        <div class="min-h-screen flex flex-col items-center">
            <div class="w-full md:max-w-5xl p-4 sm:p-6 bg-white shadow-md sm:rounded-lg prose">
                <div class="max-w-7xl mx-auto px-0 sm:px-6 py-8 sm:py-16 text-gray-800">

                    <!-- Hero Section -->
                    <section class="text-center mb-12 sm:mt-10 sm:mb-20">
                        <h1 class="text-3xl sm:text-5xl font-bold mb-6">
                            Welcome to Our Community
                        </h1>

                        <p class="max-w-3xl mx-auto text-lg text-gray-600 leading-8">
                            Our community is built on safety, respect, collaboration, and a shared commitment
                            to maintaining a secure and welcoming environment for all residents.
                            Through active community participation and responsible governance,
                            we strive to create a neighbourhood where families can thrive and residents
                            can enjoy a high quality of life.
                        </p>
                    </section>

                    <!-- Security Highlight -->
                    <section class="bg-gray-100 rounded-3xl p-5 sm:p-10 mt-10 mb-20">
                        <div class="grid lg:grid-cols-2 gap-10 items-center">
                            <div>
                                <h2 class="text-3xl font-bold mb-5">
                                    Security Is Our Highest Priority
                                </h2>

                                <p class="text-gray-700 leading-8 mb-4">
                                    The safety and wellbeing of our residents remain at the centre of our community vision.
                                    We continuously work with security providers, trustees, and residents to maintain
                                    a proactive and responsive security environment.
                                </p>

                                <p class="text-gray-700 leading-8 mb-4">
                                    Security initiatives may include controlled access management,
                                    perimeter monitoring, incident reporting procedures,
                                    emergency response coordination, and ongoing security assessments.
                                </p>

                                <p class="text-gray-700 leading-8">
                                    Residents are encouraged to remain vigilant, report suspicious activity,
                                    and support community safety initiatives that help protect our neighbourhood.
                                </p>
                            </div>

                            <div class="bg-white rounded-2xl p-4 sm:p-8 shadow-sm">
                                <h3 class="text-xl font-semibold mb-4">
                                    Community Safety Focus Areas
                                </h3>

                                <ul class="space-y-3 text-gray-700">
                                    <li>• Access control and visitor management</li>
                                    <li>• Perimeter and infrastructure security</li>
                                    <li>• Incident reporting and response</li>
                                    <li>• Community awareness initiatives</li>
                                    <li>• Collaboration with security providers</li>
                                    <li>• Emergency preparedness planning</li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <!-- Community Values -->
                    <section class="mt-10 mb-20">
                        <div class="text-center mb-12">
                            <h2 class="text-3xl font-bold mb-4">
                                Our Community Values
                            </h2>

                            <p class="text-gray-600 max-w-3xl mx-auto">
                                We believe that strong communities are built through mutual respect,
                                transparency, accountability, and active participation from residents.
                            </p>
                        </div>

                        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6 mt-10">
                            <div class="bg-white border rounded-2xl p-6 shadow-sm">
                                <h3 class="font-semibold text-xl mb-3">Safety</h3>
                                <p class="text-gray-600">
                                    Maintaining a secure and protected environment for all residents.
                                </p>
                            </div>

                            <div class="bg-white border rounded-2xl p-6 shadow-sm">
                                <h3 class="font-semibold text-xl mb-3">Community</h3>
                                <p class="text-gray-600">
                                    Encouraging neighbourly relationships and community involvement.
                                </p>
                            </div>

                            <div class="bg-white border rounded-2xl p-6 shadow-sm">
                                <h3 class="font-semibold text-xl mb-3">Transparency</h3>
                                <p class="text-gray-600">
                                    Promoting open communication and responsible governance.
                                </p>
                            </div>

                            <div class="bg-white border rounded-2xl p-6 shadow-sm">
                                <h3 class="font-semibold text-xl mb-3">Sustainability</h3>
                                <p class="text-gray-600">
                                    Supporting responsible maintenance and long-term community growth.
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- Committee Portfolios -->
                    <section class="mt-10 mb-20">
                        <div class="text-center mb-12">
                            <h2 class="text-3xl font-bold mb-4">
                                Committee Portfolios
                            </h2>

                            <p class="text-gray-600 max-w-3xl mx-auto">
                                Our committee members and volunteers help oversee important areas
                                within the community to ensure effective management and continuous improvement.
                            </p>
                        </div>

                        <div class="grid md:grid-cols-2 gap-8 mt-10">

                            <div class="border rounded-2xl p-4 sm:p-8 bg-white shadow-sm">
                                <h3 class="text-2xl font-semibold mb-4">
                                    Chairman and Vice Chairman
                                </h3>

                                <p class="text-gray-700 leading-7">
                                    Provide overall leadership, strategic direction, and governance oversight
                                    for the community, ensuring that the Riebeeck Village HOA (RVHOA) operates effectively and in the best
                                    interests of residents.
                                </p>
                            </div>

                            <div class="border rounded-2xl p-4 sm:p-8 bg-white shadow-sm">
                                <h3 class="text-2xl font-semibold mb-4">
                                    Communication
                                </h3>

                                <p class="text-gray-700 leading-7">
                                    Manages communication channels, resident engagement, and community outreach
                                    to ensure transparent and effective communication between the RVHOA and residents.   
                                </p>
                            </div>

                            <div class="border rounded-2xl p-4 sm:p-8 bg-white shadow-sm">
                                <h3 class="text-2xl font-semibold mb-4">
                                    Finance Portfolio
                                </h3>

                                <p class="text-gray-700 leading-7">
                                    Responsible for budgeting, financial oversight, levy management,
                                    expenditure monitoring, and supporting the long-term financial
                                    sustainability of the community.
                                </p>
                            </div>

                            <div class="border rounded-2xl p-4 sm:p-8 bg-white shadow-sm">
                                <h3 class="text-2xl font-semibold mb-4">
                                    Security Portfolio
                                </h3>

                                <p class="text-gray-700 leading-7">
                                    Oversees community safety initiatives, security operations,
                                    access control systems, camera surveillance, incident management, and coordination
                                    with security providers.
                                </p>
                            </div>                          

                            <div class="border rounded-2xl p-4 sm:p-8 bg-white shadow-sm">
                                <h3 class="text-2xl font-semibold mb-4">
                                    Maintenance Portfolio
                                </h3>

                                <p class="text-gray-700 leading-7">
                                    Focuses on the upkeep of common areas, infrastructure,
                                    landscaping, facilities, and maintenance planning throughout the enclosure.
                                </p>
                            </div>

                            <div class="border rounded-2xl p-4 sm:p-8 bg-white shadow-sm">
                                <h3 class="text-2xl font-semibold mb-4">
                                    Community Engagement Portfolio
                                </h3>

                                <p class="text-gray-700 leading-7">
                                    Supports communication between residents and the RVHOA,
                                    promotes community participation, and assists with events
                                    and resident engagement initiatives.
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- Resident Participation -->
                    <section class="bg-gray-100 rounded-3xl p-5 sm:p-10 mt-10 mb-20">
                        <div class="text-center max-w-4xl mx-auto">
                            <h2 class="text-3xl font-bold mb-6">
                                Resident Participation Matters
                            </h2>

                            <p class="text-gray-700 leading-8 mb-4">
                                A successful community depends on active resident involvement.
                                We encourage all residents to contribute ideas, participate in meetings,
                                support community initiatives, and help maintain the standards that
                                make our neighbourhood a great place to live.
                            </p>

                            <p class="text-gray-700 leading-8">
                                Together, we can continue building a secure, well-managed,
                                and welcoming community for current and future residents.
                            </p>
                        </div>
                    </section>

                </div>
            </div>
        </div>
    </div>
</x-layouts::home.header>
