<?php

    $available_permissions = array(
        array(
            'permission_category_key' => 'global',
            'permission_category_title' => __("Global permissions"),
            'permissions' => array(
                array(
                    'permission_key' => '*',
                    'permission_desc' => __("Grants all permissions in the system, including administrative permissions.")
                )
            )
        ),
        array(
            'permission_category_key' => 'general',
            'permission_category_title' => __("General and account settings"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.change_password',
                    'permission_desc' => __("Allows users to change their own account password.")
                ),
                array(
                    'permission_key' => 'main.delete_own_account',
                    'permission_desc' => __("Allows users to request deletion of their own account.")
                ),
                array(
                    'permission_key' => 'main.display.dashboard',
                    'permission_desc' => __("Allows accessing the main application dashboard.")
                ),
                array(
                    'permission_key' => 'main.display.user_settings',
                    'permission_desc' => __("Allows accessing personal account settings.")
                ),
                array(
                    'permission_key' => 'main.display.organization',
                    'permission_desc' => __("Allows accessing organizations panel.")
                ),
                array(
                    'permission_key' => 'main.register',
                    'permission_desc' => __("Allows unauthenticated visitors to submit a new account registration.")
                ),
                array(
                    'permission_key' => 'main.registration_is_unique',
                    'permission_desc' => __("Identifies the public endpoint for checking whether registration details already exist; the route does not enforce this permission.")
                ),
                array(
                    'permission_key' => 'main.save_otp',
                    'permission_desc' => __("Allows configuring and enabling two-factor authentication for the current account after OTP validation.")
                ),
                array(
                    'permission_key' => 'main.settings_appearance',
                    'permission_desc' => __("Allows changing personal appearance settings, including the theme and code editor theme.")
                )
            )
        ),
        array(
            'permission_category_key' => 'channels',
            'permission_category_title' => __("Channels and problem sets"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.channels.*',
                    'permission_desc' => __("Grants all permissions under the main.channels namespace, including channel, content and problem set management.")
                ),
                array(
                    'permission_key' => 'main.channels.archive_channel',
                    'permission_desc' => __("Allows archiving and restoring channels.")
                ),
                array(
                    'permission_key' => 'main.channels.create_channel',
                    'permission_desc' => __("Allows creating new channels.")
                ),
                array(
                    'permission_key' => 'main.channels.create_problemset',
                    'permission_desc' => __("Allows creating new problem sets within channels.")
                ),
                array(
                    'permission_key' => 'main.channels.modify_problemset',
                    'permission_desc' => __("Allows modifying existing problem sets, including their titles, prerequisites and publication times.")
                ),
                array(
                    'permission_key' => 'main.channels.search',
                    'permission_desc' => __("Allows searching published channels, problem sets and content by title.")
                ),
                array(
                    'permission_key' => 'main.display.detailed_scoreboard',
                    'permission_desc' => __("Allows displaying detailed scoreboard of channel.")
                ),
                array(
                    'permission_key' => 'main.channels.update_channel_layout',
                    'permission_desc' => __("Allows updating channel layouts and the arrangement of their contents.")
                ),
                array(
                    'permission_key' => 'main.display.channel',
                    'permission_desc' => __("Allows accessing individual channel pages.")
                ),
                array(
                    'permission_key' => 'main.display.channels',
                    'permission_desc' => __("Allows accessing the Discover page for browsing channels and learning resources.")
                ),
                array(
                    'permission_key' => 'main.display.channels.*',
                    'permission_desc' => __("Grants all permissions under the main.display.channels namespace, including creator pages and content authoring forms.")
                )
            )
        ),
        array(
            'permission_category_key' => 'content',
            'permission_category_title' => __("Problems and learning content"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.channels.add_content',
                    'permission_desc' => __("Allows adding learning content to a problem set; the problem creation handler also checks this permission.")
                ),
                array(
                    'permission_key' => 'main.channels.add_problem',
                    'permission_desc' => __("Allows adding problems to a problem set; the learning content creation handler also checks this permission.")
                ),
                array(
                    'permission_key' => 'main.display.all_resources',
                    'permission_desc' => __("Allows accessing resources that are not yet published or otherwise unavailable under the normal problem set availability checks.")
                ),
                array(
                    'permission_key' => 'main.display.channels.addcontent',
                    'permission_desc' => __("Allows accessing the form for adding learning content to a problem set.")
                ),
                array(
                    'permission_key' => 'main.display.channels.addproblem',
                    'permission_desc' => __("Allows accessing the form for adding a problem to a problem set.")
                ),
                array(
                    'permission_key' => 'main.display.channels.creatorcenter',
                    'permission_desc' => __("Allows accessing the Creator Center.")
                ),
                array(
                    'permission_key' => 'main.display.content',
                    'permission_desc' => __("Allows accessing individual problems and learning content pages, subject to resource availability.")
                ),
                array(
                    'permission_key' => 'main.display.video',
                    'permission_desc' => __("Allows accessing the video content page.")
                ),
                array(
                    'permission_key' => 'main.get_content',
                    'permission_desc' => __("Identifies the endpoint for delivering content files such as PDFs, CTF attachments and videos; access is determined by resource visibility rather than this permission.")
                )
            )
        ),
        array(
            'permission_category_key' => 'submissions',
            'permission_category_title' => __("Submitting solutions"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.request_ctf_hosting',
                    'permission_desc' => __("Allows requesting a hosted CTF challenge session.")
                ),
                array(
                    'permission_key' => 'main.save_form',
                    'permission_desc' => __("Allows submitting answers to form-based tasks for later grading.")
                ),
                array(
                    'permission_key' => 'main.send_alg_solution',
                    'permission_desc' => __("Allows submitting algorithmic and database task solutions for automated evaluation.")
                ),
                array(
                    'permission_key' => 'main.verify_*',
                    'permission_desc' => __("Grants verification permissions matching this wildcard, including CTF flag verification and test answer verification.")
                ),
                array(
                    'permission_key' => 'main.verify_ctf',
                    'permission_desc' => __("Allows submitting a CTF flag for verification and recording the result.")
                ),
                array(
                    'permission_key' => 'main.verify_test',
                    'permission_desc' => __("Allows submitting test answers for automatic grading and recording the result.")
                )
            )
        ),
        array(
            'permission_category_key' => 'results',
            'permission_category_title' => __("Results and grading"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.channels.check_form',
                    'permission_desc' => __("Allows manually grading submitted forms, assigning points and adding feedback.")
                ),
                array(
                    'permission_key' => 'main.display.algresult.user',
                    'permission_desc' => __("Allows accessing the algorithmic solution result page; own submissions are shown by default.")
                ),
                array(
                    'permission_key' => 'main.display.all_results',
                    'permission_desc' => __("Allows viewing results belonging to other users and additional diagnostic details where available.")
                ),
                array(
                    'permission_key' => 'main.display.channels.check_the_form',
                    'permission_desc' => __("Allows accessing the interface for reviewing and grading submitted forms.")
                ),
                array(
                    'permission_key' => 'main.display.ctfresult.user',
                    'permission_desc' => __("Allows accessing the CTF submission result page; own submissions are shown by default.")
                ),
                array(
                    'permission_key' => 'main.display.dbtresult.user',
                    'permission_desc' => __("Allows accessing the database task result page; own submissions are shown by default.")
                ),
                array(
                    'permission_key' => 'main.display.formresult.user',
                    'permission_desc' => __("Allows accessing the form submission result page; own submissions are shown by default.")
                ),
                array(
                    'permission_key' => 'main.display.mysolutions',
                    'permission_desc' => __("Allows accessing the page listing the current user's submissions and results.")
                ),
                array(
                    'permission_key' => 'main.display.testresult.user',
                    'permission_desc' => __("Allows accessing the test submission result page; own submissions are shown by default.")
                ),
                array(
                    'permission_key' => 'main.solutions.exec.*',
                    'permission_desc' => __("Grants all permissions under the main.solutions.exec namespace, including silent execution and rechecking submissions.")
                ),
                array(
                    'permission_key' => 'main.solutions.exec.recheck',
                    'permission_desc' => __("Allows executing a new evaluation of an existing submission.")
                ),
                array(
                    'permission_key' => 'main.solutions.exec.silent',
                    'permission_desc' => __("Allows submitting solutions in silent execution mode.")
                ),
                array(
                    'permission_key' => 'main.solutions.request_recheck',
                    'permission_desc' => __("Allows requesting the reevaluation of an existing submission.")
                )
            )
        ),
        array(
            'permission_category_key' => 'social',
            'permission_category_title' => __("Social features"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.social.follow_channel',
                    'permission_desc' => __("Allows following and unfollowing channels.")
                ),
                array(
                    'permission_key' => 'main.social.star_content',
                    'permission_desc' => __("Allows adding content to and removing it from starred items.")
                )
            )
        ),
        array(
            'permission_category_key' => 'user_management',
            'permission_category_title' => __("User management"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.user_management.*',
                    'permission_desc' => __("Grants all permissions under the main.user_management namespace, including account creation, editing and deletion.")
                ),
                array(
                    'permission_key' => 'main.user_management.create_user',
                    'permission_desc' => __("Allows creating user accounts and assigning a role, subject to the account creation checks.")
                ),
                array(
                    'permission_key' => 'main.user_management.modify_user',
                    'permission_desc' => __("Allows modifying user account details and replacing assigned roles, subject to the implemented role checks.")
                ),
                array(
                    'permission_key' => 'main.user_management.remove_user',
                    'permission_desc' => __("Allows deleting user accounts, subject to the implemented role hierarchy checks.")
                )
            )
        ),
        array(
            'permission_category_key' => 'role_management',
            'permission_category_title' => __("Role management"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.role_management.*',
                    'permission_desc' => __("Grants all permissions under the main.role_management namespace, including role creation, modification and deletion.")
                ),
                array(
                    'permission_key' => 'main.role_management.create_role',
                    'permission_desc' => __("Allows creating new roles and assigning permissions to them, subject to the role hierarchy and permission checks.")
                ),
                array(
                    'permission_key' => 'main.role_management.modify_role',
                    'permission_desc' => __("Allows modifying existing roles, including their details, priority and assigned permissions, subject to the role hierarchy and permission checks.")
                ),
                array(
                    'permission_key' => 'main.role_management.delete_role',
                    'permission_desc' => __("Allows deleting existing roles, subject to the role hierarchy checks.")
                )
            )
        ),
        array(
            'permission_category_key' => 'organizations',
            'permission_category_title' => __("Organization management"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.organizations.*',
                    'permission_desc' => __("Grants all permissions under the main.organizations namespace, including organization applications, membership invitations and organization management.")
                ),
                array(
                    'permission_key' => 'main.organizations.create',
                    'permission_desc' => __("Allows creating organizations directly through the administration panel.")
                ),
                array(
                    'permission_key' => 'main.organizations.delete',
                    'permission_desc' => __("Allows deleting existing organizations.")
                ),
                array(
                    'permission_key' => 'main.organizations.invite',
                    'permission_desc' => __("Allows generating invitation links for organizations.")
                ),
                array(
                    'permission_key' => 'main.organizations.join',
                    'permission_desc' => __("Allows joining an organization using a valid invitation.")
                ),
                array(
                    'permission_key' => 'main.organizations.modify',
                    'permission_desc' => __("Allows editing existing organizations, including their details and contact information.")
                ),
                array(
                    'permission_key' => 'main.organizations.submit_form',
                    'permission_desc' => __("Allows submitting an application to create an organization for verification.")
                )
            )
        ),
        array(
            'permission_category_key' => 'portal',
            'permission_category_title' => __("Portal management"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.display.portal.*',
                    'permission_desc' => __("Grants all permissions under the main.display.portal namespace, including portal settings and post editing pages.")
                ),
                array(
                    'permission_key' => 'main.display.portal.addpost',
                    'permission_desc' => __("Allows accessing the form for creating a portal post.")
                ),
                array(
                    'permission_key' => 'main.display.portal.modifypost',
                    'permission_desc' => __("Allows accessing the form for editing a portal post.")
                ),
                array(
                    'permission_key' => 'main.display.portal.settings',
                    'permission_desc' => __("Allows accessing the portal management page.")
                ),
                array(
                    'permission_key' => 'main.portal.*',
                    'permission_desc' => __("Grants all permissions under the main.portal namespace, including portal content and resource management.")
                ),
                array(
                    'permission_key' => 'main.portal.addpost',
                    'permission_desc' => __("Allows creating and publishing portal posts.")
                ),
                array(
                    'permission_key' => 'main.portal.deletepost',
                    'permission_desc' => __("Allows deleting existing portal posts.")
                ),
                array(
                    'permission_key' => 'main.portal.modify_content',
                    'permission_desc' => __("Allows editing static portal pages, including the home page, FAQ and contact information.")
                ),
                array(
                    'permission_key' => 'main.portal.modify_resources',
                    'permission_desc' => __("Allows managing portal resources, files, visual assets and related portal settings.")
                ),
                array(
                    'permission_key' => 'main.portal.modifypost',
                    'permission_desc' => __("Allows editing existing portal posts.")
                ),
                array(
                    'permission_key' => 'main.portal.settings',
                    'permission_desc' => __("Controls the visibility of the Portal management navigation item when the portal is enabled.")
                ),
                array(
                    'permission_key' => 'main.portal.tinyupload',
                    'permission_desc' => __("Allows uploading images through the portal rich text editor.")
                )
            )
        ),
        array(
            'permission_category_key' => 'administration',
            'permission_category_title' => __("System administration"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.admin.modify_config',
                    'permission_desc' => __("Allows changing system configuration, including general settings and plugin configuration.")
                ),
                array(
                    'permission_key' => 'main.display.admin.configuration',
                    'permission_desc' => __("Allows accessing the system configuration and administration page.")
                )
            )
        ),
        array(
            'permission_category_key' => 'diagnostics',
            'permission_category_title' => __("Diagnostics and logs"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.diag_server_resources',
                    'permission_desc' => __("Allows requesting server resource information, subject to the additional diagnostics permission.")
                ),
                array(
                    'permission_key' => 'main.display.admin.diagnostics',
                    'permission_desc' => __("Allows accessing system diagnostics, diagnostic checks and server resource information.")
                ),
                array(
                    'permission_key' => 'main.display.admin.logs',
                    'permission_desc' => __("Allows accessing the system logs page.")
                )
            )
        ),
        array(
            'permission_category_key' => 'plugins',
            'permission_category_title' => __("Plugin management"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.admin.plugins.download',
                    'permission_desc' => __("Allows downloading community plugins from a repository through the plugin manager.")
                ),
                array(
                    'permission_key' => 'main.admin.plugins.install',
                    'permission_desc' => __("Allows installing community plugins through the plugin manager.")
                ),
                array(
                    'permission_key' => 'main.admin.plugins.uninstall',
                    'permission_desc' => __("Allows uninstalling community plugins through the plugin manager.")
                ),
                array(
                    'permission_key' => 'main.download_plugin',
                    'permission_desc' => __("Allows access to the plugin download route; the plugin manager additionally requires main.admin.plugins.download.")
                )
            )
        ),
        array(
            'permission_category_key' => 'worker_api',
            'permission_category_title' => __("Worker API"),
            'permissions' => array(
                array(
                    'permission_key' => 'main.api_get_results',
                    'permission_desc' => __("Identifies the worker endpoint for reporting and processing submission results; the route uses worker authentication instead of this user permission.")
                ),
                array(
                    'permission_key' => 'main.ask_for_inout',
                    'permission_desc' => __("Identifies the worker endpoint for retrieving problem test data or private CTF resources; the route uses worker authentication instead of this user permission.")
                ),
                array(
                    'permission_key' => 'main.ping',
                    'permission_desc' => __("Identifies the worker heartbeat and status reporting endpoint; the route uses worker authentication instead of this user permission.")
                )
            )
        )
    );
