<x-layouts::home.header :title="$title ?? null">
    <div class="pt-24 bg-gray-100 [overflow-wrap:anywhere]">
        <div class="min-h-screen flex flex-col items-center">
            <div class="w-full md:max-w-5xl p-4 sm:p-6 bg-white shadow-md sm:rounded-lg prose">
                <div class="max-w-6xl mx-auto px-0 sm:px-6 py-8 sm:py-16 text-gray-800">

                    <!-- Hero Section -->
                    <section class="text-center mb-12 sm:mt-10 sm:mb-20">
                        <h1 class="text-3xl sm:text-5xl font-bold mb-6">
                            Community Documents
                        </h1>

                        <p class="max-w-3xl mx-auto text-lg text-gray-600 leading-8">
                            Welcome to the Riebeeck Village HOA (RVHOA) Documents Centre. This section provides important
                            documents and application forms for new residents and homeowners.
                            Please download, complete, and submit the required documentation
                            to the managing agent for processing.
                        </p>
                        </br>
                        <p class="max-w-3xl mx-auto text-lg text-gray-600 leading-8">
                            <strong>Alternatively, you can signup on the portal to submit your application and register your detail online.</strong>
                        </p>
                    </section>

                    <!-- Information Section -->
                    <section class="bg-gray-100 rounded-3xl p-5 sm:p-10 mt-10 mb-20">
                        <div class="grid lg:grid-cols-2 gap-10 items-center">

                            <div>
                                <h2 class="text-3xl font-bold mb-5">
                                    New Resident Applications
                                </h2>

                                <p class="text-gray-700 leading-8 mb-4">
                                    All new residents, owners, and tenants are required to complete
                                    the RVHOA application and registration process before occupying
                                    or residing within the community.
                                </p>

                                <p class="text-gray-700 leading-8 mb-4">
                                    The application helps the RVHOA managing agent maintain accurate resident records,
                                    improve communication, and support community security procedures.
                                </p>

                                <p class="text-gray-700 leading-8">
                                    Once completed, all forms and supporting documents must be submitted
                                    directly to the managing agent for review and approval.
                                </p>
                            </div>

                            <div class="bg-white rounded-2xl p-4 sm:p-8 shadow-sm">
                                <h3 class="text-xl font-semibold mb-4">
                                    Application Process
                                </h3>

                                <ol class="space-y-4 text-gray-700 list-decimal pl-5">
                                    <li>Download the RVHOA application form</li>
                                    <li>Complete all required sections</li>
                                    <li>Attach supporting documentation</li>
                                    <li>Submit the completed application to the managing agent</li>
                                    <li>Await confirmation and approval</li>
                                </ol>
                            </div>

                        </div>
                    </section>

                    <!-- Document Downloads -->
                    <section class="mt-10 mb-20">

                        <div class="text-center mb-12">
                            <h2 class="text-3xl font-bold mb-4">
                                Available Documents
                            </h2>

                            <p class="text-gray-600 max-w-3xl mx-auto">
                                Download the required forms and documentation below.
                            </p>
                        </div>

                        <div class="space-y-6">

                            <!-- HOA Application Card -->
                            <div class="bg-white border rounded-2xl p-4 sm:p-8 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">

                                <div>
                                    <h3 class="text-2xl font-semibold mb-2">
                                        RVHOA Membership Application Form
                                    </h3>

                                    <p class="text-gray-600 leading-7">
                                        Application form for new owners, tenants, or residents applying
                                        for registration within the community.
                                    </p>
                                </div>

                                <div>
                                    <a href="#"
                                    class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-gray-900 text-white font-medium hover:bg-gray-700 transition">
                                        Download PDF
                                    </a>
                                </div>

                            </div>

                            <!-- Vehicle Registration Document Card -->
                            <div class="bg-white border rounded-2xl p-4 sm:p-8 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">

                                <div>
                                    <h3 class="text-2xl font-semibold mb-2">
                                        Vehicle Registration Form
                                    </h3>

                                    <p class="text-gray-600 leading-7">
                                        Form for registering vehicles within the community.
                                    </p>
                                </div>

                                <div>
                                    <a href="#"
                                    class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-gray-900 text-white font-medium hover:bg-gray-700 transition">
                                        Download PDF
                                    </a>
                                </div>

                            </div>

                            <!-- Rules and Conduct Document -->
                            <div class="bg-white border rounded-2xl p-4 sm:p-8 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">

                                <div>
                                    <h3 class="text-2xl font-semibold mb-2">
                                        RVHOA Rules and Conduct Guidelines
                                    </h3>

                                    <p class="text-gray-600 leading-7">
                                        Overview of community rules, estate regulations,
                                        and conduct guidelines applicable to all residents.
                                    </p>
                                </div>

                                <div>
                                    <a href="#"
                                    class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-gray-900 text-white font-medium hover:bg-gray-700 transition">
                                        Download PDF
                                    </a>
                                </div>

                            </div>

                        </div>

                    </section>

                    <!-- Submission Information -->
                    <section class="bg-gray-100 rounded-3xl p-5 sm:p-10">

                        <div class="max-w-4xl mx-auto text-center">

                            <h2 class="text-3xl font-bold mb-6">
                                RVHOA Submission Information
                            </h2>

                            <p class="text-gray-700 leading-8 mb-4">
                                Completed applications and supporting documents must be submitted
                                directly to the managing agent at <strong>14 Platberg St</strong> for processing and approval.
                            </p>

                            <p class="text-gray-700 leading-8 mb-4">
                                Incomplete applications may delay the approval process.
                                Please ensure that all required information and supporting
                                documents are included before submission.
                            </p>

                            <p class="text-gray-700 leading-8">
                                For assistance or further information, please contact the
                                managing agent through the official RVHOA communication channels.
                            </p>

                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-layouts::home.header>
