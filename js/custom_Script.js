$( document ).ready(function() {
    // $("#side_panel").css('left', '-360px');
    // $("#map").css('left', '40px');
    // $("#side_panel_dragbar").css('left', '40px');
    //
    // // $( ".ui-dialog-titlebar-close" ).remove();
    //
    // $('.fixed-side-bar a').not('.fixed-side-bar .units-btn a').click(function(){
    //     $( "#side_panel" ).animate({
    //         left: "-360",
    //         }, 1000, function() {
    //         // Animation complete.
    //         });
    //         $( "#map" ).animate({
    //             left: "40",
    //         }, 1000, function() {
    //             // Animation complete.
    //         });
    //         $( "#side_panel_dragbar" ).animate({
    //             left: "40",
    //         }, 1000, function() {
    //             // Animation complete.
    //         });
    // });

    // stopping to not overload the server
    // topHeaderStatusIcons();
    // set timeout
    // var tid = setTimeout(topHeaderStatusIcons, 30000);
    var tid = null;
    function topHeaderStatusIcons() {
        // do some stuff...
        $.ajax({
            type: "POST",
            url: "func/fn_objects.php",
            data: {
                cmd: "load_object_data"
            },
            dataType: "json",
            cache: !1,
            error: function(e, t) {
                tid = setTimeout(topHeaderStatusIcons, 30000); // repeat myself
            },
            success: function(e) {
                
                for(var t in e) e[t] = transformToObjectData(e[t]);

                var total = 0;
                var online = 0;
                var idel = 0;
                var problem = 0;
                    for(var t in e) {
                        
                        total++;
                        if(e[t].status == 'm' || e[t].status == 's' || e[t].status == 'i')
                        {
                            online++;
                        }
                        if(e[t].status == 'i')
                        {
                            idel++;
                        }
                        if(e[t].status == false || e[t].status == 'off')
                        {
                            problem++;
                        }
                    }

                // console.log('total= '+total);
                // console.log('online= '+online);
                // console.log('idel= '+idel);
                // console.log('problem= '+problem);
                $('.top_panel_btn_objects_numb').html(total);
                $('.top_panel_btn_objects_online').html(online);
                $('.top_panel_btn_objects_offline').html(problem);
                $('.top_panel_btn_objects_parked_on').html(idel);
            }
        })
        tid = setTimeout(topHeaderStatusIcons, 30000); // repeat myself
    }
    function abortTimer() { // to be called when you want to stop the timer
    clearTimeout(tid);
    }
    
    $('.top_panel_btn_objects_numb').click(function(){
        $("#topHeader_status_total").dialog("open");
    });
    $('.top_panel_btn_objects_online').click(function(){
        $("#topHeader_status_online").dialog("open");
    });
    $('.top_panel_btn_objects_offline').click(function(){
        $("#topHeader_status_problem").dialog("open");
    });
    $('.top_panel_btn_objects_parked_on').click(function(){
        $("#topHeader_status_idel").dialog("open");
    });
    /* new edit inventory */
    $(".icon-inventory").click(function(){
        console.log("imei "+ imei)
        $("#sidePanel_inventory_dialog_list_grid").jqGrid({ // new edit grid 
            url: "func/fn_objects.php?cmd=load_inventory_data&imei="+imei,
            datatype: "json",
            colNames: [la.INVENTORY_NAME, la.INVENTORY_NUMBER,la.INVENTORY_STROING_CATEGORY,la.SENSORS],
            colModel: [{
                name: "name",
                index: "name",
                width: 200
            }, {
                name: "number",
                index: "number",
                width: 263
            },{
                name: "storing_category",
                index: "storing_category",
                width: 110,
                align: "center"
            },{
                name: "sensors",
                index: "sensors",
                width: 110,
                align: "center"
            }],
            rowNum: 10,
            //rowList: [25, 50, 75, 100, 200],
            //pager: "#topHeader_status_object_idel_list_grid_pager",
            //sortname: "name",
            //sortorder: "asc",
            viewrecords: !0,
            height: "620px",
            width: "820",
            shrinkToFit: !1,
            multiselect: !1,
            beforeSelectRow: function(e, t) {
            //	return "input" === t.target.tagName.toLowerCase()
            }
        }),$("#sidePanel_inventory_dialog_list_grid").setGridParam({
            url: "func/fn_objects.php?cmd=load_inventory_data&imei=" + imei
        }), $("#sidePanel_inventory_dialog_list_grid").trigger("reloadGrid"),
        $("#sidePanel_inventory_dialog").dialog("open");
    });
    //$(".object-action-menu a").click(function(){imei = $(this).attr("tag");console.log(imei + " wow");});

    /* */
    $('#dialog_address_search_all').click(function(){
        //$("#topHeader_search_all_list_grid").dialog("close");
        //$("#topHeader_search_all_list_grid").jqGrid('GridUnload');
        //  if (e.keyCode == 13)
        //  {
            //  var val = document.getElementById("dialog_address_search_all_input").value;
            //  alert(val);
            // $("#topHeader_search_all").dialog("open");
        //  }
    });

    $('#dialog_address_search_all_input').keyup(function(){
         var val = document.getElementById("dialog_address_search_all_input").value;
         if(val == '')
         {
            $("#autocomplete_result").empty();
         }
         else
         {
            $("#autocomplete_result").empty();
            $.ajax({
                type: "POST",
                url: "func/fn_objects.php",
                data: {cmd:'auto_complete_search',search_val:val},
                success: function(e) {
                    console.log('success'+e[0]);
                    var len = e.length;
                    console.log('length'+e.length);
                    $("#autocomplete_result").empty();
                    for( var i = 0; i<len; i++){
                        $("#autocomplete_result").append("<li class='autocomplete_result_row'  data-lat='" + e[i]['lat'] + "' data-lng='" + e[i]['lng'] + "' style='cursor: pointer'><img src='" + e[i]['icon'] + "' style='width: 26px;'/>"+e[i]['name']+"</li>");
                    }
                     //alert(e[0]);
                    // $("#dialog_address_search_all_input").autocomplete({
                    //     source: e
                    // });
                    // var search_result = [];
                    // for(var i=0;i<e.length;i++)
                    // {
                    //     search_result[i] = e[i][0];
                    //     //console.log(e[i][0]);
                    //     //console.log(countries[i]);
                    // }
                    // var options = {
                    //     data:e
                    // };
                    // console.log('success');
                    // $("#dialog_address_search_all_input").easyAutocomplete(options);
                    // autocomplete(document.getElementById("dialog_address_search_all_input"),e);
                }
            });
         }
    });

    $( "#autocomplete_result" ).on( "click","li", function() {
        var id = $(this).attr('id');
        var lat = $(this).attr('data-lat');
        var lng = $(this).attr('data-lng');
        if(lat == '0' || lng == '0' )
        {
            notifyBox("info", la.INFORMATION, la.NO_DATA_HAS_BEEN_RECEIVED_YET)
            return false;
        }
        utilsPointOnMap(lat, lng);

    });

    $(".top_header_object_export_button").on("click", function(){

        $("#topHeader_status_object_list_grid").table2excel({
            // exclude CSS class
            name:"all_objects",
            filename:"all_objects",//do not include extension
            fileext:".xls" // file extension
        });     
    });
    $(".top_header_object_export_button2").on("click", function(){

        $("#topHeader_status_object_online_list_grid").table2excel({
            // exclude CSS class
            name:"online_objects",
            filename:"online_objects",//do not include extension
            fileext:".xls" // file extension
        });     
    });
    $(".top_header_object_export_button3").on("click", function(){

        $("#topHeader_status_object_problem_list_grid").table2excel({
            // exclude CSS class
            name:"problem_objects",
            filename:"problem_objects",//do not include extension
            fileext:".xls" // file extension
        });     
    });
    $(".top_header_object_export_button4").on("click", function(){

        $("#topHeader_status_object_idel_list_grid").table2excel({
            // exclude CSS class
            name:"idel_objects",
            filename:"idel_objects",//do not include extension
            fileext:".xls" // file extension
        });     
    });

    // $(".pdfButtonexportClass").click(function(){
    //     var doc = new jsPDF();
    //     var elementHTML = $('#contentholder').html();
    //     var specialElementHandlers = {
    //         '#toPdf': function (element, renderer) {
    //             return true;
    //         }
    //     };
    //     doc.fromHTML(elementHTML, 15, 15, {
    //         'width': 170,
    //         'elementHandlers': specialElementHandlers
    //     });
        
    //     // Save the PDF
    //     doc.save('sample-document.pdf');
    // });

    // new edit live cars dropdown
    

});

function sidePanelOpen() {

    settingsclosebutton();
    show_pointclosebutton();
    dashboardclosebutton();
    address_searchclosebutton();
    reportsclosebutton();
    tachographclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    maintenanceclosebutton();
    expensesclosebutton();
    cmdclosebutton();
    chatclosebutton();
    imgclosebutton();

    if( $("#side_panel").css('left') == '-360px') {

        $( "#side_panel" ).animate({
            left: "0",
            }, 1000, function() {
            // Animation complete.
            });
            $( "#map" ).animate({
                left: "365",
            }, 1000, function() {
                // Animation complete.
            });
            $( "#side_panel_dragbar" ).animate({
                left: "360",
            }, 1000, function() {
                // Animation complete.
            });
            $( "#bottom_panel" ).animate({
                left: "365",
                width: "81%"
            }, 1000, function() {
                // Animation complete.
            });
    }
    else
    {
        $( "#side_panel" ).animate({
        left: "-360",
        }, 1000, function() {
        // Animation complete.
        });
        $( "#map" ).animate({
            left: "40",
        }, 1000, function() {
            // Animation complete.
        });
        $( "#side_panel_dragbar" ).animate({
            left: "40",
        }, 1000, function() {
            // Animation complete.
        });
        $( "#bottom_panel" ).animate({
            left: "40",
            width: "98%"
        }, 1000, function() {
            // Animation complete.
        });
    }
    // if($('#bottom_panel').css('display')=='block')
    // {
        // $('#bottom_panel').animate({left:'-400px',},1000,function(){});
    // }
    // $('#bottom_panel').toggleClass('show');

  }
function sitting_slider()
{
    dashboardclosebutton();
    show_pointclosebutton();
    address_searchclosebutton();
    reportsclosebutton();
    tachographclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    maintenanceclosebutton();
    expensesclosebutton();
    cmdclosebutton();
    chatclosebutton();
    imgclosebutton();

    $('.ui-dialog[aria-describedby=dialog_settings]').show();
    $('.ui-dialog[aria-describedby=dialog_settings]').toggleClass('expanded');
    // $(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_settings] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_settings] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="settingsclosebutton();"><span></span></button>');

    $( "#bottom_panel" ).animate({
        left: "40",
        width: "98%"
        }, 1000, function() {
        // Animation complete.
    });
}
function settingsclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_settings]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
    // if($('#bottom_panel').css('display')=='block'){
    //     $('#bottom_panel').css('left','-400px');
    // }
    
}

function dashboard_slider()
{
    settingsclosebutton();
    show_pointclosebutton();
    address_searchclosebutton();
    reportsclosebutton();
    tachographclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    maintenanceclosebutton();
    expensesclosebutton();
    cmdclosebutton();
    chatclosebutton();
    imgclosebutton();

    $('.ui-dialog[aria-describedby=dialog_dashboard]').show();
    $('.ui-dialog[aria-describedby=dialog_dashboard]').toggleClass('expanded');
    // $(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_dashboard] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_dashboard] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="dashboardclosebutton();"><span></span></button>');
    $( "#bottom_panel" ).animate({
        left: "40",
        width: "98%"
        }, 1000, function() {
        // Animation complete.
    });
    
}
function dashboardclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_dashboard]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function show_point_slider()
{
    settingsclosebutton();
    dashboardclosebutton();
    address_searchclosebutton();
    reportsclosebutton();
    tachographclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    maintenanceclosebutton();
    expensesclosebutton();
    cmdclosebutton();
    chatclosebutton();
    imgclosebutton();

    $('.ui-dialog[aria-describedby=dialog_show_point]').show();
    $('.ui-dialog[aria-describedby=dialog_show_point]').toggleClass('expanded');
    // $(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_show_point] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_show_point] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="show_pointclosebutton();"><span></span></button>');
}
function show_pointclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_show_point]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function address_search_slider()
{
    settingsclosebutton();
    dashboardclosebutton();
    show_pointclosebutton();
    reportsclosebutton();
    tachographclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    maintenanceclosebutton();
    expensesclosebutton();
    cmdclosebutton();
    chatclosebutton();
    // $('.ui-dialog[aria-describedby=dialog_address_search]').show();
    // $('.ui-dialog[aria-describedby=dialog_address_search]').toggleClass('expanded');
    // $(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_address_search] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_address_search] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="reportsclosebutton();"><span></span></button>');


   }
function address_searchclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_address_search]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function reportsOpen_slider()
{

    /////////////////////////////////////////////////
	var user =  $('body').attr('data-user');
    var plus_btn =  $('body').attr('data-plus-btn');
    console.log('user= '+user);
    var usersplit = user.split(' ');
    if(usersplit[0] == 'subuser' || (usersplit[0] == 'manager' && usersplit.length == 2))
    {
        console.log('subuser');
        
    }
    else if(usersplit[0] == 'manager' && usersplit.length == 2)
    {
        console.log('manager');
    }
    if(plus_btn == "true")
    {
        $('.ui-icon-plus').parent().hide();
        $('.icon-remove3').parent().hide();
    }

	/////////////////////////////////////////////////

    settingsclosebutton();
    dashboardclosebutton();
    show_pointclosebutton();
    address_searchclosebutton();
    tachographclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    maintenanceclosebutton();
    expensesclosebutton();
    cmdclosebutton();
    chatclosebutton();
    imgclosebutton();

    $('.ui-dialog[aria-describedby=dialog_reports]').show();
    $('.ui-dialog[aria-describedby=dialog_reports]').toggleClass('expanded');
    //$(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_reports] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_reports] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="reportsclosebutton();"><span></span></button>');
    $( "#bottom_panel" ).animate({
        left: "40",
        width: "98%"
        }, 1000, function() {
        // Animation complete.
    });
}
function reportsclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_reports]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function tachographOpen_slider()
{

    /////////////////////////////////////////////////
	var user =  $('body').attr('data-user');
    var plus_btn =  $('body').attr('data-plus-btn');
    console.log('user= '+user);
    var usersplit = user.split(' ');
    if(usersplit[0] == 'subuser' || (usersplit[0] == 'manager' && usersplit.length == 2))
    {
        console.log('subuser');
    }
    else if(usersplit[0] == 'manager' && usersplit.length == 2)
    {
        console.log('manager');
    }
    if(plus_btn == "true")
    {
        $('.ui-icon-plus').parent().hide();
        $('.icon-remove3').parent().hide();
    }
	/////////////////////////////////////////////////

    settingsclosebutton();
    dashboardclosebutton();
    show_pointclosebutton();
    reportsclosebutton();
    address_searchclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    maintenanceclosebutton();
    expensesclosebutton();
    cmdclosebutton();
    chatclosebutton();
    imgclosebutton();

    $('.ui-dialog[aria-describedby=dialog_tachograph]').show();
    $('.ui-dialog[aria-describedby=dialog_tachograph]').toggleClass('expanded');
    // $(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_tachograph] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_tachograph] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="tachographclosebutton();"><span></span></button>');
    $( "#bottom_panel" ).animate({
        left: "40",
        width: "98%"
        }, 1000, function() {
        // Animation complete.
    });
}
function tachographclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_tachograph]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function tasksOpen_slider()
{

    /////////////////////////////////////////////////
	var user =  $('body').attr('data-user');
    var plus_btn =  $('body').attr('data-plus-btn');
    console.log('user= '+user);
    var usersplit = user.split(' ');
    if(usersplit[0] == 'subuser' || (usersplit[0] == 'manager' && usersplit.length == 2))
    {
        console.log('subuser');
    }
    else if(usersplit[0] == 'manager' && usersplit.length == 2)
    {
        console.log('manager');
    }
    if(plus_btn == "true")
    {
        $('.ui-icon-plus').parent().hide();
        $('.icon-remove3').parent().hide();
    }
	/////////////////////////////////////////////////

    settingsclosebutton();
    dashboardclosebutton();
    show_pointclosebutton();
    reportsclosebutton();
    tachographclosebutton();
    address_searchclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    maintenanceclosebutton();
    expensesclosebutton();
    cmdclosebutton();
    chatclosebutton();
    imgclosebutton();

    $('.ui-dialog[aria-describedby=dialog_tasks]').show();
    $('.ui-dialog[aria-describedby=dialog_tasks]').toggleClass('expanded');
    // $(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_tasks] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_tasks] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="tasksclosebutton();"><span></span></button>');
    $( "#bottom_panel" ).animate({
        left: "40",
        width: "98%"
        }, 1000, function() {
        // Animation complete.
    });
}
function tasksclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_tasks]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function rilogbookOpen_slider(privilege)
{

    /////////////////////////////////////////////////
	var user =  $('body').attr('data-user');
    var plus_btn =  $('body').attr('data-plus-btn');
    console.log('user= '+user);
    var usersplit = user.split(' ');
    if(usersplit[0] == 'subuser' || (usersplit[0] == 'manager' && usersplit.length == 2))
    {
        console.log('subuser');
    }
    else if(usersplit[0] == 'manager' && usersplit.length == 2)
    {
        console.log('manager');
    }
    if(plus_btn == "true")
    {
        $('.ui-icon-plus').parent().hide();
        $('.icon-remove3').parent().hide();
    }
	/////////////////////////////////////////////////

    if(privilege)
    {
        settingsclosebutton();
        dashboardclosebutton();
        show_pointclosebutton();
        reportsclosebutton();
        tachographclosebutton();
        address_searchclosebutton();
        tasksclosebutton();
        dtcclosebutton();
        maintenanceclosebutton();
        expensesclosebutton();
        cmdclosebutton();
        chatclosebutton();
        imgclosebutton();

        $('.ui-dialog[aria-describedby=dialog_rilogbook]').show();
        $('.ui-dialog[aria-describedby=dialog_rilogbook]').toggleClass('expanded');
        // $(".ui-dialog-titlebar-close" ).remove();
        $(".ui-dialog[aria-describedby=dialog_rilogbook] .ui-dialog-titlebar").empty();
        $(".ui-dialog[aria-describedby=dialog_rilogbook] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="rilogbookclosebutton();"><span></span></button>');
        $( "#bottom_panel" ).animate({
            left: "40",
            width: "98%"
            }, 1000, function() {
            // Animation complete.
        });
    }
}
function rilogbookclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_rilogbook]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function dtcOpen_slider()
{

    /////////////////////////////////////////////////
	var user =  $('body').attr('data-user');
    var plus_btn =  $('body').attr('data-plus-btn');
    console.log('user= '+user);
    var usersplit = user.split(' ');
    if(usersplit[0] == 'subuser' || (usersplit[0] == 'manager' && usersplit.length == 2))
    {
        console.log('subuser');
    }
    else if(usersplit[0] == 'manager' && usersplit.length == 2)
    {
        console.log('manager');
    }
    if(plus_btn == "true")
    {
        $('.ui-icon-plus').parent().hide();
        $('.icon-remove3').parent().hide();
    }
	/////////////////////////////////////////////////

    settingsclosebutton();
    dashboardclosebutton();
    show_pointclosebutton();
    reportsclosebutton();
    tachographclosebutton();
    address_searchclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    maintenanceclosebutton();
    expensesclosebutton();
    cmdclosebutton();
    chatclosebutton();
    imgclosebutton();

    $('.ui-dialog[aria-describedby=dialog_dtc]').show();
    $('.ui-dialog[aria-describedby=dialog_dtc]').toggleClass('expanded');
    // $(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_dtc] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_dtc] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="dtcclosebutton();"><span></span></button>');
    $( "#bottom_panel" ).animate({
        left: "40",
        width: "98%"
        }, 1000, function() {
        // Animation complete.
    });
}
function dtcclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_dtc]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function maintenanceOpen_slider()
{

    /////////////////////////////////////////////////
	var user =  $('body').attr('data-user');
    var plus_btn =  $('body').attr('data-plus-btn');
    console.log('user= '+user);
    var usersplit = user.split(' ');
    if(usersplit[0] == 'subuser' || (usersplit[0] == 'manager' && usersplit.length == 2))
    {
        console.log('subuser');
    }
    else if(usersplit[0] == 'manager' && usersplit.length == 2)
    {
        console.log('manager');
    }
    if(plus_btn == "true")
    {
        $('.ui-icon-plus').parent().hide();
        $('.icon-remove3').parent().hide();
    }
	/////////////////////////////////////////////////

    settingsclosebutton();
    dashboardclosebutton();
    show_pointclosebutton();
    reportsclosebutton();
    tachographclosebutton();
    address_searchclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    expensesclosebutton();
    cmdclosebutton();
    chatclosebutton();
    imgclosebutton();

    $('.ui-dialog[aria-describedby=dialog_maintenance]').show();
    $('.ui-dialog[aria-describedby=dialog_maintenance]').toggleClass('expanded');
    // $(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_maintenance] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_maintenance] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="maintenanceclosebutton();"><span></span></button>');
    $( "#bottom_panel" ).animate({
        left: "40",
        width: "98%"
        }, 1000, function() {
        // Animation complete.
    });
}
function maintenanceclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_maintenance]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function expensesOpen_slider()
{

    /////////////////////////////////////////////////
	var user =  $('body').attr('data-user');
    var plus_btn =  $('body').attr('data-plus-btn');
    console.log('user= '+user);
    var usersplit = user.split(' ');
    if(usersplit[0] == 'subuser' || (usersplit[0] == 'manager' && usersplit.length == 2))
    {
        console.log('subuser');
    }
    else if(usersplit[0] == 'manager' && usersplit.length == 2)
    {
        console.log('manager');
    }
    if(plus_btn == "true")
    {
        $('.ui-icon-plus').parent().hide();
        $('.icon-remove3').parent().hide();
    }
	/////////////////////////////////////////////////

    settingsclosebutton();
    dashboardclosebutton();
    show_pointclosebutton();
    reportsclosebutton();
    tachographclosebutton();
    address_searchclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    maintenanceclosebutton();
    cmdclosebutton();
    chatclosebutton();
    imgclosebutton();

    $('.ui-dialog[aria-describedby=dialog_expenses]').show();
    $('.ui-dialog[aria-describedby=dialog_expenses]').toggleClass('expanded');
    // $(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_expenses] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_expenses] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="expensesclosebutton();"><span></span></button>');
    $( "#bottom_panel" ).animate({
        left: "40",
        width: "98%"
        }, 1000, function() {
        // Animation complete.
    });
}
function expensesclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_expenses]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function cmdOpen_slider()
{

    /////////////////////////////////////////////////
	var user =  $('body').attr('data-user');
    var plus_btn =  $('body').attr('data-plus-btn');
    console.log('user= '+user);
    var usersplit = user.split(' ');
    if(usersplit[0] == 'subuser' || (usersplit[0] == 'manager' && usersplit.length == 2))
    {
        console.log('subuser');
    }
    else if(usersplit[0] == 'manager' && usersplit.length == 2)
    {
        console.log('manager');
    }
    if(plus_btn == "true")
    {
        $('.ui-icon-plus').parent().hide();
        $('.icon-remove3').parent().hide();
    }
	/////////////////////////////////////////////////

    settingsclosebutton();
    dashboardclosebutton();
    show_pointclosebutton();
    reportsclosebutton();
    tachographclosebutton();
    address_searchclosebutton();
    tasksclosebutton();
    rilogbookclosebutton();
    dtcclosebutton();
    maintenanceclosebutton();
    expensesclosebutton();
    chatclosebutton();
    imgclosebutton();

    $('.ui-dialog[aria-describedby=dialog_cmd]').show();
    $('.ui-dialog[aria-describedby=dialog_cmd]').toggleClass('expanded');
    // $(".ui-dialog-titlebar-close" ).remove();
    $(".ui-dialog[aria-describedby=dialog_cmd] .ui-dialog-titlebar").empty();
    $(".ui-dialog[aria-describedby=dialog_cmd] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="cmdclosebutton();"><span></span></button>');
    $( "#bottom_panel" ).animate({
        left: "40",
        width: "98%"
        }, 1000, function() {
        // Animation complete.
    });
}
function cmdclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_cmd]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function chatOpen_slider(privilege)
{

    /////////////////////////////////////////////////
	var user =  $('body').attr('data-user');
    var plus_btn =  $('body').attr('data-plus-btn');
    console.log('user= '+user);
    var usersplit = user.split(' ');
    if(usersplit[0] == 'subuser' || (usersplit[0] == 'manager' && usersplit.length == 2))
    {
        console.log('subuser');
    }
    else if(usersplit[0] == 'manager' && usersplit.length == 2)
    {
        console.log('manager');
    }
    if(plus_btn == "true")
    {
        $('.ui-icon-plus').parent().hide();
        $('.icon-remove3').parent().hide();
    }
	/////////////////////////////////////////////////

    if(privilege)
    {
        settingsclosebutton();
        dashboardclosebutton();
        show_pointclosebutton();
        reportsclosebutton();
        tachographclosebutton();
        address_searchclosebutton();
        tasksclosebutton();
        rilogbookclosebutton();
        dtcclosebutton();
        maintenanceclosebutton();
        expensesclosebutton();
        cmdclosebutton();
        imgclosebutton();

        $('.ui-dialog[aria-describedby=dialog_chat]').show();
        $('.ui-dialog[aria-describedby=dialog_chat]').toggleClass('expanded');
        // $(".ui-dialog-titlebar-close" ).remove();
        $(".ui-dialog[aria-describedby=dialog_chat] .ui-dialog-titlebar").empty();
        $(".ui-dialog[aria-describedby=dialog_chat] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="chatclosebutton();"><span></span></button>');
        $( "#bottom_panel" ).animate({
            left: "40",
            width: "98%"
            }, 1000, function() {
            // Animation complete.
        });
    }
}
function chatclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_chat]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
}

function imgOpen_slider(privilege)
{

    /////////////////////////////////////////////////
	var user =  $('body').attr('data-user');
    var plus_btn =  $('body').attr('data-plus-btn');
    console.log('user= '+user);
    var usersplit = user.split(' ');
    if(usersplit[0] == 'subuser' || (usersplit[0] == 'manager' && usersplit.length == 2))
    {
        console.log('subuser');
    }
    else if(usersplit[0] == 'manager' && usersplit.length == 2)
    {
        console.log('manager');
    }
    if(plus_btn == "true")
    {
        $('.ui-icon-plus').parent().hide();
        $('.icon-remove3').parent().hide();
    }
	/////////////////////////////////////////////////

    if(privilege)
    {
        settingsclosebutton();
        dashboardclosebutton();
        show_pointclosebutton();
        reportsclosebutton();
        tachographclosebutton();
        address_searchclosebutton();
        tasksclosebutton();
        rilogbookclosebutton();
        dtcclosebutton();
        maintenanceclosebutton();
        expensesclosebutton();
        cmdclosebutton();
        chatclosebutton();

        $('.ui-dialog[aria-describedby=dialog_image_gallery]').show();
        $('.ui-dialog[aria-describedby=dialog_image_gallery]').toggleClass('expanded');
        // $(".ui-dialog-titlebar-close" ).remove();
        $(".ui-dialog[aria-describedby=dialog_image_gallery] .ui-dialog-titlebar").empty();
        $(".ui-dialog[aria-describedby=dialog_image_gallery] .ui-dialog-titlebar").prepend('<button class="slider-close-button" onclick="imgclosebutton();"><span></span></button>');
        $( "#bottom_panel" ).animate({
            left: "40",
            width: "98%"
            }, 1000, function() {
            // Animation complete.
        });
    }
}
function imgclosebutton(){
    $('.ui-dialog[aria-describedby=dialog_image_gallery]').removeClass('expanded');
    $('.ui-widget-overlay').remove();
    $('#dialog_address_search1').removeClass('show');
}

function utilsSearchAll()
{
    var val = document.getElementById("dialog_address_search_all_input").value;
    $("#topHeader_search_all_list_grid").jqGrid("clearGridData", true).trigger("reloadGrid"),
    $("#topHeader_search_all_list_grid").jqGrid({
		url: "func/fn_objects.php?cmd=search_all&s=" + val,
		datatype: "json",
		colNames: [la.NAME, la.IMEI, la.SPEED,la.ACTIVE,la.EXPIRES_ON],
		colModel: [{
			name: "name",
			index: "name",
			width: 200
		}, {
			name: "imei",
			index: "gs_objects.imei",
			width: 263
		}, {
			name: "speed",
			index: "speed",
			width: 136
		}, {
			name: "active",
			index: "active",
			width: 90,
			align: "center"
		}, {
			name: "object_expire_dt",
			index: "object_expire_dt",
			width: 110,
			align: "center"
		}],
		rowNum: 50,
		rowList: [25, 50, 75, 100, 200],
		pager: "#topHeader_search_all_list_grid_pager",
		sortname: "name",
		sortorder: "asc",
		viewrecords: !0,
		height: "313px",
		width: "1000",
        minHeight: 350,
		shrinkToFit: !1,
		multiselect: !1,
		beforeSelectRow: function(e, t) {
			return "input" === t.target.tagName.toLowerCase()
		}
	 }), $("#topHeader_search_all_list_grid").setCaption('<div class="row4"><input id="settings_main_object_list_innser_search_All" class="inputbox-search" type="text" value="" placeholder="' + la.SEARCH + '" maxlength="25"></div>'), $("#settings_main_object_list_innser_search_All").bind("keyup", function(e) {
		$("#topHeader_search_all_list_grid").setGridParam({
			url: "func/fn_objects.php?cmd=search_all&s=" + this.value
		}), $("#topHeader_search_all_list_grid").trigger("reloadGrid")
	 });
     
}


